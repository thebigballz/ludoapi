<?php

namespace Tests\Feature\Game;

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use App\Models\Wallet;
use App\Services\FirebaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LowBalanceJoinTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(FirebaseService::class, function ($mock) {
            $mock->shouldReceive('addPlayerToRoom')->zeroOrMoreTimes();
            $mock->shouldReceive('ensurePlayerInRoom')->zeroOrMoreTimes();
            $mock->shouldReceive('setCanStartAt')->zeroOrMoreTimes();
            $mock->shouldReceive('startRoom')->zeroOrMoreTimes();
        });
    }

    public function test_low_balance_user_cannot_join_even_after_retrying(): void
    {
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id, 'balance' => 10.00]);

        $game = Game::factory()->create([
            'status'       => 'waiting',
            'stake_amount' => 100.00,
        ]);

        Sanctum::actingAs($user);

        // First attempt fails with 422
        $first = $this->postJson('/api/v1/games/join', ['game_id' => $game->id]);
        $first->assertStatus(422)
            ->assertJson(['message' => 'Insufficient wallet balance.']);

        $this->assertDatabaseCount('game_players', 0);
        $this->assertDatabaseCount('game_escrows', 0);

        // Retry attempt must ALSO fail with 422 and never join the table
        $retry = $this->postJson('/api/v1/games/join', ['game_id' => $game->id]);
        $retry->assertStatus(422)
            ->assertJson(['message' => 'Insufficient wallet balance.']);

        $this->assertDatabaseCount('game_players', 0);
        $this->assertDatabaseCount('game_escrows', 0);
    }

    public function test_existing_player_row_without_held_escrow_still_cannot_bypass_balance_check(): void
    {
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id, 'balance' => 0.00]);

        $game = Game::factory()->create([
            'status'       => 'waiting',
            'stake_amount' => 50.00,
        ]);

        // Simulate a stale player record left behind without an escrow hold
        GamePlayer::create([
            'game_id'        => $game->id,
            'user_id'        => $user->id,
            'color'          => 'red',
            'pawn_positions' => [-1, -1, -1, -1],
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/games/join', ['game_id' => $game->id]);
        $response->assertStatus(422)
            ->assertJson(['message' => 'Insufficient wallet balance.']);

        $this->assertDatabaseCount('game_escrows', 0);
    }
}
