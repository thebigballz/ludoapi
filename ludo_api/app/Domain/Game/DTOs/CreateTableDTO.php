<?php

namespace App\Domain\Game\DTOs;

readonly class CreateTableDTO
{
    public function __construct(
        public ?int $userId = null,
        public float $stakeAmount = 0.0,
        public int $minPlayers = 2,
        public int $maxPlayers = 4,
    ) {}

    public static function fromRequest(array $data, int $userId): self
    {
        return new self(
            userId:      $userId,
            stakeAmount: (float) $data['stake_amount'],
            minPlayers:  (int) ($data['min_players'] ?? config('ludo.min_players', 2)),
            maxPlayers:  (int) ($data['max_players'] ?? config('ludo.max_players', 4)),
        );
    }
}
