<?php

namespace App\Domain\Game\Actions;

use App\Domain\Game\DTOs\CreateTableDTO;
use App\Models\Game;
use Illuminate\Support\Facades\Log;

class ReplenishWaitingTables
{
    public function __construct(
        private readonly CreateGameTable $createGameTable,
    ) {}

    /**
     * Ensures that for every standard stake level, at least one 'waiting' table exists.
     * If no 'waiting' table exists for a stake level, a fresh table is automatically created.
     */
    public function execute(): void
    {
        $defaultStakes = config('ludo.default_stakes', [0, 10, 50, 100, 500]);
        $minPlayers = (int) config('ludo.min_players', 2);
        $maxPlayers = (int) config('ludo.max_players', 4);

        foreach ($defaultStakes as $stake) {
            $stakeFloat = (float) $stake;

            $hasWaiting = Game::where('status', 'waiting')
                ->where('stake_amount', $stakeFloat)
                ->exists();

            if (! $hasWaiting) {
                Log::info("ReplenishWaitingTables: Auto-creating waiting table for stake KES {$stakeFloat}");

                $this->createGameTable->execute(new CreateTableDTO(
                    stakeAmount: $stakeFloat,
                    minPlayers:  $minPlayers,
                    maxPlayers:  $maxPlayers,
                ));
            }
        }
    }
}
