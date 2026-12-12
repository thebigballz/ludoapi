<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class GameResource extends JsonResource
{
    public function toArray($request): array
    {
        // Include players and their status
        $players = $this->whenLoaded('players', fn () =>
            $this->players->map(fn ($p) => [
                'user_id'        => $p->user_id,
                'color'          => $p->color,
                'result'         => $p->result,
                'status'         => $p->status,
                'pawn_positions' => $p->pawn_positions,
            ])
        );

        return [
            'id'                   => $this->id,
            'firebase_room_id'     => $this->firebase_room_id,
            'status'               => $this->status,
            'stake_amount'         => number_format($this->stake_amount, 2),
            'platform_fee'         => number_format($this->platform_fee, 2),
            'min_players'          => $this->minPlayers(),
            'max_players'          => $this->maxPlayers(),
            'winner_id'            => $this->winner_id,
            'current_turn_user_id' => $this->current_turn_user_id,
            'turn_number'          => $this->turn_number,
            'phase'                => $this->phase,
            'dice_roll'            => $this->dice_roll,
            'state_version'        => $this->state_version,
            'can_start_at'         => $this->can_start_at?->toIso8601String(),
            'can_start_at_ms'      => $this->can_start_at?->getTimestampMs(),
            'started_at'           => $this->started_at?->toDateTimeString(),
            'ended_at'             => $this->ended_at?->toDateTimeString(),
            'players'              => $players,
        ];
    }
}
