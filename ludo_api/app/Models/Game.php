<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Game extends Model
{

use HasFactory;
    protected $fillable = [
        'firebase_room_id',
        'status',
        'stake_amount',
        'platform_fee',
        'min_players',
        'max_players',
        'winner_id',
        'current_turn_user_id',
        'turn_number',
        'phase',
        'dice_roll',
        'state_version',
        'can_start_at',
        'turn_deadline_at',
        'started_at',
        'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'stake_amount'  => 'decimal:2',
            'platform_fee'  => 'decimal:2',
            'min_players'   => 'integer',
            'max_players'   => 'integer',
            'turn_number'   => 'integer',
            'dice_roll'     => 'integer',
            'state_version' => 'integer',
            'can_start_at'     => 'datetime',
            'turn_deadline_at' => 'datetime',
            'started_at'       => 'datetime',
            'ended_at'      => 'datetime',
        ];
    }

    public function players()
    {
        return $this->hasMany(GamePlayer::class);
    }

    public function winner()
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    public function escrows()
    {
        return $this->hasMany(GameEscrow::class);
    }

    public function minPlayers(): int
    {
        return (int) ($this->min_players ?? config('ludo.min_players', 2));
    }

    public function maxPlayers(): int
    {
        return (int) ($this->max_players ?? config('ludo.max_players', 4));
    }

    public function isFull(): bool
    {
        return $this->players()->count() >= $this->maxPlayers();
    }

    public function hasEnoughPlayersToStart(): bool
    {
        return $this->players()->count() >= $this->minPlayers();
    }

    public function canStartNow(): bool
    {
        if ($this->status !== 'waiting' || ! $this->hasEnoughPlayersToStart()) {
            return false;
        }

        if ($this->isFull()) {
            return true;
        }

        return $this->can_start_at !== null
            && now()->greaterThanOrEqualTo($this->can_start_at);
    }

    public function hasPlayer(int $userId): bool
    {
        return $this->players()->where('user_id', $userId)->exists();
    }

    public function currentTurnPlayer()
    {
        return $this->belongsTo(User::class, 'current_turn_user_id');
    }
}
