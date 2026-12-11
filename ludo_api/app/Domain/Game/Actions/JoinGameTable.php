<?php

namespace App\Domain\Game\Actions;

use App\Domain\Game\Exceptions\GameAlreadyStartedException;
use App\Domain\Game\Exceptions\TableFullException;
use App\Domain\Wallet\Actions\HoldEscrow;
use App\Domain\Wallet\Exceptions\InsufficientBalanceException;
use App\Models\Game;
use App\Models\GameEscrow;
use App\Models\GamePlayer;
use App\Models\User;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class JoinGameTable
{
    public function __construct(
        private readonly HoldEscrow $holdEscrow,
        private readonly StartGame $startGame,
        private readonly FirebaseService $firebaseService,
    ) {}

    /**
     * @throws GameAlreadyStartedException
     * @throws TableFullException
     * @throws InsufficientBalanceException
     */
    public function execute(Game $game, User $user): GamePlayer
    {
        return DB::transaction(function () use ($game, $user) {
            // Serialize join requests for this game. Other join requests
            // must wait until this transaction completes.
            $lockedGame = Game::query()
                ->whereKey($game->id)
                ->lockForUpdate()
                ->firstOrFail();

            $wallet = $user->wallet()->lockForUpdate()->first();

            // Check existing membership before checking whether the table
            // is full. A returning player must not be treated as a new one.
            $existingPlayer = $lockedGame->players()
                ->where('user_id', $user->id)
                ->first();

            if ($existingPlayer) {
                if ((float) $lockedGame->stake_amount > 0) {
                    $hasHeldEscrow = $wallet !== null && GameEscrow::where('game_id', $lockedGame->id)
                        ->where('wallet_id', $wallet->id)
                        ->where('status', 'held')
                        ->exists();

                    if (! $hasHeldEscrow) {
                        if ($wallet === null) {
                            throw new InsufficientBalanceException();
                        }

                        $this->holdEscrow->execute($wallet, $lockedGame);
                    }
                }

                // Repair Firebase membership if the earlier write failed
                // or the player's Firebase records are missing/stale.
                $this->firebaseService->ensurePlayerInRoom(
                    $lockedGame->firebase_room_id,
                    $user->id,
                    $user->name,
                    $existingPlayer->color,
                );

                return $existingPlayer;
            }

            if ($lockedGame->status !== 'waiting') {
                throw new GameAlreadyStartedException();
            }

            if ($lockedGame->isFull()) {
                throw new TableFullException();
            }

            $takenColors = $lockedGame->players()
                ->pluck('color')
                ->toArray();

            Log::info("JoinGameTable: game {$lockedGame->id}, user {$user->id}, takenColors: " . implode(',', $takenColors));

            $allColors = ['red', 'green', 'yellow', 'blue'];

            $color = collect($allColors)
                ->diff($takenColors)
                ->first();

            if ($color === null) {
                throw new TableFullException();
            }

            // Hold escrow BEFORE inserting the player row so a failed balance check
            // can never leave a GamePlayer record behind.
            if ((float) $lockedGame->stake_amount > 0) {
                if ($wallet === null) {
                    throw new InsufficientBalanceException();
                }

                $this->holdEscrow->execute($wallet, $lockedGame);
            }

            $player = GamePlayer::create([
                'game_id'        => $lockedGame->id,
                'user_id'        => $user->id,
                'color'          => $color,
                'pawn_positions' => [-1, -1, -1, -1],
            ]);

            // Sync Firebase before the client opens its room listener.
            $this->firebaseService->addPlayerToRoom(
                $lockedGame->firebase_room_id,
                $user->id,
                $user->name,
                $color,
            );

            $lockedGame->refresh();

            if ($lockedGame->isFull()) {
                $this->startGame->execute($lockedGame);
            } elseif ($lockedGame->hasEnoughPlayersToStart() && $lockedGame->can_start_at === null) {
                $canStartAt = now()->addSeconds((int) config('ludo.start_wait_seconds', 60));
                $lockedGame->update(['can_start_at' => $canStartAt]);
                $this->firebaseService->setCanStartAt(
                    $lockedGame->firebase_room_id,
                    $canStartAt->getTimestampMs(),
                );
            }

            return $player;
        }, 3);
    }
}
