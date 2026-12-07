<?php

namespace App\Domain\Game\Actions;

use App\Domain\Game\Exceptions\InvalidGameStateException;
use App\Domain\Wallet\Actions\RefundEscrow;
use App\Models\Game;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\DB;

class AbandonGame
{
    public function __construct(
        private readonly RefundEscrow    $refundEscrow,
        private readonly FirebaseService $firebaseService,
    ) {}

    /**
     * End a stale game nobody is playing anymore: mark it abandoned,
     * refund every held escrow and close the Firebase room.
     *
     * Unlike CancelGame (admin-initiated), this is meant to be called
     * unconditionally by the expire-abandoned scheduler: the caller is
     * responsible for having verified the game is stale.
     */
    public function execute(Game $game): Game
    {
        return DB::transaction(function () use ($game) {
            $lockedGame = Game::whereKey($game->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Re-check under lock: the game may have finished or been
            // cancelled between the scheduler's query and now.
            if (! in_array($lockedGame->status, ['waiting', 'active'])) {
                throw new InvalidGameStateException(
                    'Game is already over — nothing to abandon.'
                );
            }

            $lockedGame->update([
                'status'   => 'abandoned',
                'ended_at' => now(),
            ]);

            $lockedGame->players()->update(['result' => 'abandoned']);

            $this->refundEscrow->execute($lockedGame);

            $this->firebaseService->updateRoomStatus(
                $lockedGame->firebase_room_id,
                'abandoned'
            );

            return $lockedGame->fresh();
        });
    }
}
