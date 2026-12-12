<?php

namespace App\Domain\Game\Actions;

use App\Domain\Wallet\Actions\CreditWallet;
use App\Domain\Wallet\DTOs\TransactionDTO;
use App\Models\Game;
use App\Models\GameEscrow;
use App\Models\GamePlayer;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\DB;

class ForfeitPlayer
{
    public function __construct(
        private readonly FirebaseService $firebaseService,
    ) {}

    public function execute(Game $game, GamePlayer $player): void
    {
        DB::transaction(function () use ($game, $player) {
            // Forfeit stake (don't refund)
            GameEscrow::where('game_id', $game->id)
                ->where('wallet_id', $player->user->wallet->id)
                ->where('status', 'held')
                ->update(['status' => 'forfeited']);

            // Mark player as forfeited
            $player->update(['status' => 'forfeited']);

            // Update Firebase to mark player as forfeited
            $this->firebaseService->updatePlayerInRoom(
                $game->firebase_room_id,
                $player->user_id,
                ['status' => 'forfeited']
            );
        });
    }
}
