<?php

namespace App\Domain\Game\Actions;

use App\Domain\Game\Exceptions\InvalidGameStateException;
use App\Models\Game;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\DB;

class StartGame
{
    public function __construct(
        private readonly FirebaseService $firebaseService,
        private readonly ReplenishWaitingTables $replenishWaitingTables,
    ) {}

    /**
     * Start a game when either all slots are filled or the minimum player count
     * is reached and the waiting timer has elapsed.
     *
     * @throws InvalidGameStateException
     */
    public function execute(Game $game): Game
    {
        $startedGame = DB::transaction(function () use ($game) {
            $game = Game::whereKey($game->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($game->status !== 'waiting') {
                throw new InvalidGameStateException(
                    'Game is not waiting to start.'
                );
            }

            $players = $game->players()
                ->orderBy('id')
                ->get();

            if ($players->isEmpty()) {
                throw new InvalidGameStateException(
                    'Game has no players.'
                );
            }

            $minPlayers = $game->minPlayers();
            if ($players->count() < $minPlayers) {
                throw new InvalidGameStateException(
                    "At least {$minPlayers} players are required to start the game."
                );
            }

            if ($players->count() < $game->maxPlayers()) {
                if ($game->can_start_at === null || now()->lt($game->can_start_at)) {
                    throw new InvalidGameStateException(
                        'Waiting for more players until the start timer expires.'
                    );
                }
            }

            $firstPlayer = $players->random();
            $platformFee = round(
                (float) $game->stake_amount * $players->count() * (config('ludo.platform_fee_percent') / 100),
                2
            );

            $turnDeadline = now()
                ->addSeconds((int) config('ludo.turn_timeout_seconds', 30))
                ->startOfSecond();

            $game->update([
                'status'               => 'active',
                'platform_fee'         => $platformFee,
                'current_turn_user_id' => $firstPlayer->user_id,
                'turn_number'          => 1,
                'phase'                => 'rolling',
                'dice_roll'            => null,
                'state_version'        => 1,
                'can_start_at'         => null,
                'turn_deadline_at'     => $turnDeadline,
                'started_at'           => now(),
            ]);

            $this->firebaseService->startRoom(
                $game->firebase_room_id,
                $firstPlayer->user_id,
                $platformFee,
                $turnDeadline->getTimestampMs(),
            );

            return $game->fresh(['players']);
        });

        // Ensure a waiting table is available in the lobby for this stake tier
        $this->replenishWaitingTables->execute();

        return $startedGame;
    }
}
