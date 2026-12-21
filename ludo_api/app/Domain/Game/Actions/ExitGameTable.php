<?php

namespace App\Domain\Game\Actions;

use App\Domain\Game\Exceptions\InvalidGameStateException;
use App\Models\Game;
use App\Models\User;
use App\Models\Wallet;
use App\Services\FirebaseService;
use App\Domain\Wallet\Actions\CreditWallet;
use App\Domain\Wallet\DTOs\TransactionDTO;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class ExitGameTable
{
    public function __construct(
        private readonly FirebaseService $firebaseService,
        private readonly ForfeitPlayer   $forfeitPlayer,
        private readonly CreditWallet    $creditWallet,
        private readonly ReplenishWaitingTables $replenishWaitingTables,
    ) {}

    /**
     * @throws InvalidGameStateException
     */
    public function execute(Game $game, User $user): void
    {
        DB::transaction(function () use ($game, $user) {
            $lockedGame = Game::whereKey($game->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedGame->status, ['finished', 'cancelled'])) {
                return;
            }

            if ($lockedGame->status !== 'active') {
                throw new InvalidGameStateException(
                    'Cannot exit a game that is not active. Use leave instead.'
                );
            }

            $player = $lockedGame->players()
                ->where('user_id', $user->id)
                ->firstOrFail();

            // Perform forfeit
            $this->forfeitPlayer->execute($lockedGame, $player);

            // Check if game should end
            $remainingPlayers = $lockedGame->players()
                ->where('status', '<>', 'forfeited')
                ->get();

            if ($remainingPlayers->count() === 1) {
                // Automatically declare remaining player as winner
                $remainingPlayer = $remainingPlayers->first();

                // Pay out pot to the remaining player
                $escrows = \App\Models\GameEscrow::where('game_id', $lockedGame->id)
                    ->whereIn('status', ['held', 'forfeited']) // Include forfeited to know total
                    ->lockForUpdate()
                    ->get();

                $totalPotMinor = $escrows->sum(fn ($e) => Money::toMinor($e->amount));
                $platformFeeMinor = Money::toMinor($lockedGame->platform_fee);
                $payoutMinor = $totalPotMinor - $platformFeeMinor;

                if ($payoutMinor > 0) {
                    $this->creditWallet->execute(new TransactionDTO(
                        wallet: $remainingPlayer->user->wallet,
                        type: 'win',
                        amount: Money::fromMinor($payoutMinor),
                        reference: 'win_forfeit_game_' . $lockedGame->id,
                        description: "Winnings from forfeited game #{$lockedGame->id}",
                    ));
                }

                // Update game and player results
                $lockedGame->update([
                    'status' => 'finished',
                    'winner_id' => $remainingPlayer->user_id,
                ]);

                $lockedGame->players()->each(function ($p) use ($remainingPlayer) {
                    $p->update([
                        'result' => $p->user_id === $remainingPlayer->user_id ? 'winner' : 'loser',
                    ]);
                });

                $this->firebaseService->setWinner(
                    $lockedGame->firebase_room_id,
                    $remainingPlayer->user_id
                );
            }
        });

        // Ensure a waiting table is available in the lobby for this stake tier
        $this->replenishWaitingTables->execute();
    }
}
