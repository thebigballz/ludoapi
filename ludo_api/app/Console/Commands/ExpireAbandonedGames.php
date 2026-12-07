<?php

namespace App\Console\Commands;

use App\Domain\Game\Actions\AbandonGame;
use App\Models\Game;
use Illuminate\Console\Command;

class ExpireAbandonedGames extends Command
{
    protected $signature = 'games:expire-abandoned';
    protected $description = 'Cancel active games that have been abandoned';

    public function handle(AbandonGame $abandonGame): void
    {
        $timeout = config('ludo.turn_timeout_seconds', 30);
        // Add a buffer to ensure we don't catch players currently thinking.
        $threshold = now()->subSeconds($timeout + 60);

        $games = Game::where('status', 'active')
            ->where('updated_at', '<', $threshold)
            ->get();

        foreach ($games as $game) {
            $this->info("Cancelling abandoned game #{$game->id}");
            $abandonGame->execute($game);
        }
    }
}
