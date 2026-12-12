<?php

namespace Tests\Feature\Game;

use App\Models\Game;
use App\Models\User;
use App\Models\Wallet;
use App\Services\FirebaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExitGameTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(FirebaseService::class, function ($mock) {
            $mock->shouldReceive('createRoom')->zeroOrMoreTimes();
            $mock->shouldReceive('addPlayerToRoom')->zeroOrMoreTimes();
            $mock->shouldReceive('ensurePlayerInRoom')->zeroOrMoreTimes();
            $mock->shouldReceive('removePlayerFromRoom')->zeroOrMoreTimes();
            $mock->shouldReceive('updatePlayerInRoom')->zeroOrMoreTimes();
            $mock->shouldReceive('setWinner')->zeroOrMoreTimes();
            $mock->shouldReceive('setCanStartAt')->zeroOrMoreTimes();
            $mock->shouldReceive('startRoom')->zeroOrMoreTimes();
        });
    }

    public function test_player_forfeits_stake_on_exit(): void
    {
        $users = User::factory()->count(2)->create();
        foreach ($users as $user) {
            Wallet::create(['user_id' => $user->id, 'balance' => 1000.00]);
        }

        $game = Game::factory()->create([
            'status'       => 'active',
            'phase'        => 'rolling',
            'stake_amount' => 100.00,
            'min_players'  => 2,
            'max_players'  => 4,
        ]);

        $colors = ['red', 'green'];
        foreach ($users as $index => $user) {
            $game->players()->create([
                'user_id' => $user->id,
                'status'  => 'active',
                'color'   => $colors[$index],
            ]);
        }

        // Player 1 exits
        Sanctum::actingAs($users[0]);
        $this->postJson("/api/v1/games/{$game->id}/exit")->assertOk();

        $game->refresh();
        $player1 = $game->players()->where('user_id', $users[0]->id)->first();
        $this->assertSame('forfeited', $player1->status);

        // Game should be finished because only 1 player remains
        $this->assertSame('finished', $game->status);
    }
}
