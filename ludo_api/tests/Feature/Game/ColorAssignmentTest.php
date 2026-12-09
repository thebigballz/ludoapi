<?php

namespace Tests\Feature\Game;

use App\Domain\Game\Actions\JoinGameTable;
use App\Domain\Wallet\Actions\HoldEscrow;
use App\Models\Game;
use App\Models\GameEscrow;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $game = Game::factory()->create(['status' => 'waiting']);
        $users = User::factory()->count(4)->create();
        foreach ($users as $user) {
            Wallet::create(['user_id' => $user->id, 'balance' => 10000]);
        }

        $colors = [];
        foreach ($users as $user) {
            $player = app(JoinGameTable::class)->execute($game, $user);
            $colors[] = $player->color;
        }

        $this->assertEquals(['red', 'green', 'yellow', 'blue'], $colors);
    }

    public function test_rejoining_player_keeps_original_color(): void
    {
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
