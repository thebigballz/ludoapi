<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GamePlayer extends Model
{
    protected $fillable = [
        'game_id',
        'user_id',
        'color',
        'status',
        'result',
        'final_position',
        'pawn_positions',
    ];

    protected function casts(): array
    {
        return [
            'pawn_positions' => 'array',
            'final_position' => 'integer',
        ];
    }

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
