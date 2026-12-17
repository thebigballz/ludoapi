<?php

namespace Tests\Feature\Game;

use App\Domain\Game\Actions\JoinGameTable;
use App\Domain\Wallet\Actions\HoldEscrow;
use App\Models\Game;
use App\Models\GameEscrow;
use App\Models\User;
use App\Models\Wallet;
use App\Services\FirebaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ColorAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mock(HoldEscrow::class, function ($mock) {
            $mock->shouldReceive('execute')->andReturnUsing(function ($wallet, $game) {
                return GameEscrow::create([
                    'wallet_id' => $wallet->id,
                    'game_id'   => $game->id,
                    'amount'    => $game->stake_amount,
                    'status'    => 'held',
                ]);
            });
        });
    }

    public function test_four_players_joining_same_table_get_distinct_colors(): void
    {
        $firebaseColors = [];
        $this->mock(FirebaseService::class, function ($mock) use (&$firebaseColors) {
            $mock->shouldReceive('addPlayerToRoom')
                ->times(4)
                ->andReturnUsing(function ($roomId, $userId, $name, $color) use (&$firebaseColors) {
                    $firebaseColors[] = $color;
                });
            $mock->shouldReceive('setCanStartAt')->zeroOrMoreTimes();
            $mock->shouldReceive('startRoom')->once();
            $mock->shouldReceive('createRoom')->zeroOrMoreTimes();
        });

        $game = Game::factory()->create([
            'status'      => 'waiting',
            'min_players' => 2,
            'max_players' => 4,
        ]);
        $users = User::factory()->count(4)->create();
        foreach ($users as $user) {
            Wallet::create(['user_id' => $user->id, 'balance' => 10000]);
        }

        $colors = [];
        foreach ($users as $user) {
            Sanctum::actingAs($user);
            $response = $this->postJson('/api/v1/games/join', ['game_id' => $game->id]);
            $response->assertOk();

            $players = $response->json('game.players');
            $joined = collect($players)->firstWhere('user_id', $user->id);
            $colors[] = $joined['color'];
        }

        $this->assertEquals(['red', 'green', 'yellow', 'blue'], $colors);
        $this->assertEquals(['red', 'green', 'yellow', 'blue'], $firebaseColors);
    }

    public function test_rejoining_player_keeps_original_color(): void
    {
        $this->mock(FirebaseService::class, function ($mock) {
            $mock->shouldReceive('addPlayerToRoom')->once();
            $mock->shouldReceive('ensurePlayerInRoom')
                ->once()
                ->withArgs(fn ($roomId, $userId, $name, $color) => $color === 'red');
        });

        $game = Game::factory()->create(['status' => 'waiting']);
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id, 'balance' => 10000]);

        $player1 = app(JoinGameTable::class)->execute($game, $user);
        $this->assertEquals('red', $player1->color);

        $player2 = app(JoinGameTable::class)->execute($game, $user);
        $this->assertEquals('red', $player2->color);
        $this->assertEquals($player1->id, $player2->id);
    }

    public function test_joining_different_tables_each_gets_red(): void
    {
        $this->mock(FirebaseService::class, function ($mock) {
            $mock->shouldReceive('addPlayerToRoom')->twice();
        });

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        Wallet::create(['user_id' => $user1->id, 'balance' => 10000]);
        Wallet::create(['user_id' => $user2->id, 'balance' => 10000]);

        $game1 = Game::factory()->create(['status' => 'waiting']);
        $game2 = Game::factory()->create(['status' => 'waiting']);

        $player1 = app(JoinGameTable::class)->execute($game1, $user1);
        $player2 = app(JoinGameTable::class)->execute($game2, $user2);

        $this->assertEquals('red', $player1->color);
        $this->assertEquals('red', $player2->color);
    }
}
