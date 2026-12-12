<?php

namespace Tests\Feature\Game;

use App\Models\Game;
use App\Models\User;
use App\Models\Wallet;
use App\Services\FirebaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GameStartAndPlayersTest extends TestCase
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
            $mock->shouldReceive('setCanStartAt')->zeroOrMoreTimes();
            $mock->shouldReceive('startRoom')->zeroOrMoreTimes();
        });
    }

    public function test_two_players_trigger_60s_timer_and_can_start_once_timer_expires(): void
    {
        config()->set('ludo.start_wait_seconds', 60);
        config()->set('ludo.platform_fee_percent', 10);

        $users = User::factory()->count(2)->create();
        foreach ($users as $user) {
            Wallet::create(['user_id' => $user->id, 'balance' => 1000.00]);
        }

        $game = Game::factory()->create([
            'status'       => 'waiting',
            'stake_amount' => 100.00,
            'platform_fee' => 40.00,
            'min_players'  => 2,
            'max_players'  => 4,
        ]);

        // Player 1 joins -> no timer yet
        Sanctum::actingAs($users[0]);
        $this->postJson('/api/v1/games/join', ['game_id' => $game->id])->assertOk();
        $game->refresh();
        $this->assertNull($game->can_start_at);
        $this->assertSame('waiting', $game->status);

        // Cannot start with 1 player
        $this->postJson("/api/v1/games/{$game->id}/start")
            ->assertStatus(422)
            ->assertJson(['message' => 'At least 2 players are required to start the game.']);

        // Player 2 joins -> timer starts, game stays waiting
        Sanctum::actingAs($users[1]);
        $this->postJson('/api/v1/games/join', ['game_id' => $game->id])->assertOk();
        $game->refresh();
        $this->assertNotNull($game->can_start_at);
        $this->assertSame('waiting', $game->status);

        // Cannot start before 60s timer elapses
        $this->postJson("/api/v1/games/{$game->id}/start")
            ->assertStatus(422)
            ->assertJson(['message' => 'Waiting for more players until the start timer expires.']);

        // Fast-forward past timer expiry
        $this->travel(61)->seconds();

        $startResponse = $this->postJson("/api/v1/games/{$game->id}/start");
        $startResponse->assertOk()
            ->assertJsonPath('game.status', 'active')
            ->assertJsonPath('game.phase', 'rolling');

        $game->refresh();
        $this->assertSame('active', $game->status);
        $this->assertSame('rolling', $game->phase);
        // Platform fee recalculated for 2 actual players: 100 * 2 * 10% = 20.00
        $this->assertSame('20.00', $game->platform_fee);
        $this->assertNull($game->can_start_at);
    }

    public function test_three_players_can_start_after_timer_and_four_players_auto_start_immediately(): void
    {
        config()->set('ludo.start_wait_seconds', 60);
        config()->set('ludo.platform_fee_percent', 10);

        $users = User::factory()->count(4)->create();
        foreach ($users as $user) {
            Wallet::create(['user_id' => $user->id, 'balance' => 1000.00]);
        }

        // Case A: 3 players start after timer expires
        $threePlayerGame = Game::factory()->create([
            'status'       => 'waiting',
            'stake_amount' => 100.00,
            'min_players'  => 2,
            'max_players'  => 4,
        ]);

        foreach ([$users[0], $users[1], $users[2]] as $user) {
            Sanctum::actingAs($user);
            $this->postJson('/api/v1/games/join', ['game_id' => $threePlayerGame->id])->assertOk();
        }

        $threePlayerGame->refresh();
        $this->assertSame('waiting', $threePlayerGame->status);

        $this->travel(61)->seconds();
        Sanctum::actingAs($users[0]);
        $this->postJson("/api/v1/games/{$threePlayerGame->id}/start")->assertOk();
        $this->assertSame('active', $threePlayerGame->fresh()->status);
        $this->assertSame('30.00', $threePlayerGame->fresh()->platform_fee);

        // Case B: 4th player joins before timer expires -> auto-starts immediately
        $fourPlayerGame = Game::factory()->create([
            'status'       => 'waiting',
            'stake_amount' => 100.00,
            'min_players'  => 2,
            'max_players'  => 4,
        ]);

        foreach ($users as $index => $user) {
            Sanctum::actingAs($user);
            $res = $this->postJson('/api/v1/games/join', ['game_id' => $fourPlayerGame->id]);
            $res->assertOk();

            $expectedStatus = $index < 3 ? 'waiting' : 'active';
            $this->assertSame($expectedStatus, $res->json('game.status'));
        }

        $this->assertSame('40.00', $fourPlayerGame->fresh()->platform_fee);
    }

    public function test_leaving_below_min_players_resets_start_timer(): void
    {
        $users = User::factory()->count(2)->create();
        foreach ($users as $user) {
            Wallet::create(['user_id' => $user->id, 'balance' => 1000.00]);
        }

        $game = Game::factory()->create([
            'status'       => 'waiting',
            'stake_amount' => 100.00,
            'min_players'  => 2,
            'max_players'  => 4,
        ]);

        Sanctum::actingAs($users[0]);
        $this->postJson('/api/v1/games/join', ['game_id' => $game->id])->assertOk();

        Sanctum::actingAs($users[1]);
        $this->postJson('/api/v1/games/join', ['game_id' => $game->id])->assertOk();
        $this->assertNotNull($game->fresh()->can_start_at);

        $this->postJson("/api/v1/games/{$game->id}/leave")->assertOk();
        $this->assertNull($game->fresh()->can_start_at);
    }
}
