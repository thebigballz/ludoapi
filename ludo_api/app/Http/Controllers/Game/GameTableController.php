<?php

namespace App\Http\Controllers\Game;

use App\Domain\Game\Actions\CancelGame;
use App\Domain\Game\Actions\CreateGameTable;
use App\Domain\Game\Actions\ExitGameTable;
use App\Domain\Game\Actions\JoinGameTable;
use App\Domain\Game\Actions\LeaveGameTable;
use App\Domain\Game\Actions\MovePawn;
use App\Domain\Game\Actions\RollDice;
use App\Domain\Game\Actions\SkipTurn;
use App\Domain\Game\Actions\StartGame;
use App\Domain\Game\DTOs\CreateTableDTO;
use App\Domain\Game\Exceptions\GameAlreadyStartedException;
use App\Domain\Game\Exceptions\InvalidGameStateException;
use App\Domain\Game\Exceptions\TableFullException;
use App\Domain\Wallet\Exceptions\InsufficientBalanceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Game\CreateTableRequest;
use App\Http\Requests\Game\JoinTableRequest;
use App\Http\Requests\Game\MovePawnRequest;
use App\Http\Resources\GameResource;
use App\Models\Game;
use App\Domain\Game\Actions\ReplenishWaitingTables;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GameTableController extends Controller
{
    public function __construct(
        private readonly CreateGameTable        $createGameTable,
        private readonly JoinGameTable          $joinGameTable,
        private readonly LeaveGameTable         $leaveGameTable,
        private readonly ExitGameTable          $exitGameTable,
        private readonly CancelGame             $cancelGame,
        private readonly RollDice               $rollDice,
        private readonly MovePawn               $movePawn,
        private readonly SkipTurn               $skipTurn,
        private readonly StartGame              $startGame,
        private readonly ReplenishWaitingTables $replenishWaitingTables,
    ) {}

    public function index(Request $request): JsonResponse
    {
        // Ensure waiting tables exist for all stake tiers
        $this->replenishWaitingTables->execute();

        $user = $request->user();

        $tables = Game::where(function ($query) use ($user) {
                $query->where('status', 'waiting')
                    ->orWhere(function ($q) use ($user) {
                        $q->where('status', 'active')
                            ->whereHas('players', fn ($p) => $p->where('user_id', $user->id));
                    });
            })
            ->when($request->stake_amount, fn ($q) =>
                $q->where('stake_amount', $request->stake_amount)
            )
            ->with('players.user')
            ->latest()
            ->paginate(20);

        return response()->json([
            'tables' => GameResource::collection($tables),
        ]);
    }

    public function create(CreateTableRequest $request): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $game = $this->createGameTable->execute(
            CreateTableDTO::fromRequest($request->validated(), $request->user()->id)
        );

        if ($request->header('X-Inertia')) {
            return back()->with('success', 'Table created successfully.');
        }

        return response()->json([
            'message' => 'Table created successfully.',
            'game'    => new GameResource($game->load('players')),
        ], 201);
    }

    public function join(JoinTableRequest $request): JsonResponse
    {
        $game = Game::findOrFail($request->game_id);

        try {
            $this->joinGameTable->execute($game, $request->user());
        } catch (GameAlreadyStartedException|TableFullException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (InsufficientBalanceException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Joined table successfully.',
            'game'    => new GameResource($game->fresh()->load('players')),
        ]);
    }

    public function leave(Request $request, Game $game): JsonResponse
    {
        try {
            $this->leaveGameTable->execute($game, $request->user());
        } catch (InvalidGameStateException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Left table successfully.']);
    }

    public function exit(Request $request, Game $game): JsonResponse
    {
        try {
            $this->exitGameTable->execute($game, $request->user());
        } catch (InvalidGameStateException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Successfully exited active game. Stake forfeited.',
            'game'    => new GameResource($game->fresh()->load('players')),
        ]);
    }

    public function cancel(Request $request, Game $game): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        try {
            $this->cancelGame->execute($game);
        } catch (InvalidGameStateException $e) {
            if ($request->header('X-Inertia')) {
                return back()->with('error', $e->getMessage());
            }
            return response()->json(['message' => $e->getMessage()], 422);
        }

        if ($request->header('X-Inertia')) {
            return back()->with('success', 'Game cancelled and stakes refunded.');
        }

        return response()->json(['message' => 'Game cancelled and stakes refunded.']);
    }

    public function start(Request $request, Game $game): JsonResponse
    {
        if (! $game->hasPlayer($request->user()->id)) {
            return response()->json([
                'message' => 'You are not a player in this game.',
            ], 422);
        }

        try {
            $startedGame = $this->startGame->execute($game);
        } catch (InvalidGameStateException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Game started successfully.',
            'game'    => new GameResource($startedGame),
        ]);
    }

    public function roll(Request $request, Game $game): JsonResponse
    {
        try {
            $roll = $this->rollDice->execute(
                $game,
                $request->user()
            );
        } catch (InvalidGameStateException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Dice rolled successfully.',
            'dice_roll' => $roll,
        ]);
    }

    public function move(MovePawnRequest $request, Game $game): JsonResponse
    {
        try {
            $result = $this->movePawn->execute(
                $game,
                $request->user(),
                $request->integer('pawn_index'),
            );
        } catch (InvalidGameStateException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Pawn moved successfully.',
            'move' => [
                'pawn' => $result['pawn'],
                'from' => $result['from'],
                'to' => $result['to'],
                'captured' => $result['captured'],
            ],
            'game' => new GameResource($result['game']),
        ]);
    }

    public function skip(Request $request, Game $game): JsonResponse
    {
        try {
            $forceTimeout = $request->boolean('force_timeout');
            $turnNumber = $request->has('turn_number')
                ? $request->integer('turn_number')
                : null;
            $game = $this->skipTurn->execute($game, $request->user(), $forceTimeout, $turnNumber);
        } catch (InvalidGameStateException $e) {
            $status = $e->getCode() === 409 ? 409 : 422;
            return response()->json([
                'message' => $e->getMessage(),
            ], $status);
        }

        return response()->json([
            'message' => 'Turn skipped successfully.',
            'game' => new GameResource($game),
        ]);
    }
}
