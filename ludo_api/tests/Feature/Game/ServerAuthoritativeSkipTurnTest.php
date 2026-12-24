<?php

namespace Tests\Feature\Game;

use App\Domain\Game\Actions\SkipTurn;
use App\Domain\Game\Exceptions\InvalidGameStateException;
use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServerAuthoritativeSkipTurnTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_player_can_skip_when_no_legal_move_exists(): void
    {
        $currentPlayer = User::factory()->create();
        $nextPlayer = User::factory()->create();

        $game = Game::factory()->create([
            'status' => 'active',
            'current_turn_user_id' => $currentPlayer->id,
            'turn_number' => 1,
            'phase' => 'moving',
            'dice_roll' => 3,
            'state_version' => 4,
        ]);

        GamePlayer::create([
            'game_id' => $game->id,
            'user_id' => $currentPlayer->id,
            'color' => 'red',
            'pawn_positions' => [57, 57, 57, 57],
        ]);

        GamePlayer::create([
            'game_id' => $game->id,
            'user_id' => $nextPlayer->id,
            'color' => 'blue',
            'pawn_positions' => [-1, -1, -1, -1],
        ]);

        $result = app(SkipTurn::class)->execute($game, $currentPlayer);

        $this->assertSame($nextPlayer->id, $result->current_turn_user_id);
        $this->assertSame(2, $result->turn_number);
        $this->assertSame('rolling', $result->phase);
        $this->assertNull($result->dice_roll);
        $this->assertSame(5, $result->state_version);
    }

    public function test_skip_is_rejected_when_a_legal_move_exists(): void
    {
        $user = User::factory()->create();

        $game = Game::factory()->create([
            'status' => 'active',
            'current_turn_user_id' => $user->id,
            'turn_number' => 1,
            'phase' => 'moving',
            'dice_roll' => 6,
            'state_version' => 1,
        ]);

        GamePlayer::create([
            'game_id' => $game->id,
            'user_id' => $user->id,
            'color' => 'red',
            'pawn_positions' => [-1, 57, 57, 57],
        ]);

        $this->expectException(InvalidGameStateException::class);
        $this->expectExceptionMessage('A legal pawn move is available.');

        app(SkipTurn::class)->execute($game, $user);
    }

    public function test_opponent_can_force_skip_after_server_deadline_expires(): void
    {
        $red = User::factory()->create();
        $green = User::factory()->create();

        $game = Game::factory()->create([
            'status' => 'active',
            'current_turn_user_id' => $red->id,
            'turn_number' => 1,
            'phase' => 'rolling',
            'dice_roll' => null,
            'turn_deadline_at' => now()->subSeconds(3),
            'state_version' => 1,
        ]);

        GamePlayer::create([
            'game_id' => $game->id,
            'user_id' => $red->id,
            'color' => 'red',
            'pawn_positions' => [-1, -1, -1, -1],
        ]);

        GamePlayer::create([
            'game_id' => $game->id,
            'user_id' => $green->id,
            'color' => 'green',
            'pawn_positions' => [-1, -1, -1, -1],
        ]);

        $result = app(SkipTurn::class)->execute($game, $green, true, 1);

        $this->assertSame($green->id, $result->current_turn_user_id);
        $this->assertSame(2, $result->turn_number);
        $this->assertSame('rolling', $result->phase);
        $this->assertNotNull($result->turn_deadline_at);
        $this->assertTrue($result->turn_deadline_at->isFuture());
    }

    public function test_stale_turn_number_cannot_skip_the_next_players_turn(): void
    {
        $red = User::factory()->create();
        $green = User::factory()->create();

        $game = Game::factory()->create([
            'status' => 'active',
            'current_turn_user_id' => $green->id,
            'turn_number' => 2,
            'phase' => 'rolling',
            'dice_roll' => null,
            'turn_deadline_at' => now()->addSeconds(25),
            'state_version' => 2,
        ]);

        GamePlayer::create([
            'game_id' => $game->id,
            'user_id' => $red->id,
            'color' => 'red',
            'pawn_positions' => [-1, -1, -1, -1],
        ]);

        GamePlayer::create([
            'game_id' => $game->id,
            'user_id' => $green->id,
            'color' => 'green',
            'pawn_positions' => [-1, -1, -1, -1],
        ]);

        try {
            app(SkipTurn::class)->execute($game, $green, true, 1);
            $this->fail('Expected stale turn skip to be rejected.');
        } catch (InvalidGameStateException $e) {
            $this->assertSame(409, $e->getCode());
            $this->assertSame('This turn has already ended.', $e->getMessage());
        }

        $fresh = $game->fresh();
        $this->assertSame($green->id, $fresh->current_turn_user_id);
        $this->assertSame(2, $fresh->turn_number);
    }

    public function test_force_timeout_is_rejected_before_server_deadline(): void
    {
        $red = User::factory()->create();
        $green = User::factory()->create();

        $game = Game::factory()->create([
            'status' => 'active',
            'current_turn_user_id' => $red->id,
            'turn_number' => 1,
            'phase' => 'rolling',
            'dice_roll' => null,
            'turn_deadline_at' => now()->addSeconds(15),
            'state_version' => 1,
        ]);

        GamePlayer::create([
            'game_id' => $game->id,
            'user_id' => $red->id,
            'color' => 'red',
            'pawn_positions' => [-1, -1, -1, -1],
        ]);

        GamePlayer::create([
            'game_id' => $game->id,
            'user_id' => $green->id,
            'color' => 'green',
            'pawn_positions' => [-1, -1, -1, -1],
        ]);

        try {
            app(SkipTurn::class)->execute($game, $green, true, 1);
            $this->fail('Expected premature timeout skip to be rejected.');
        } catch (InvalidGameStateException $e) {
            $this->assertSame(409, $e->getCode());
            $this->assertSame('The turn timer has not expired yet.', $e->getMessage());
        }

        $this->assertSame($red->id, $game->fresh()->current_turn_user_id);
    }

    public function test_non_timeout_skip_by_opponent_is_still_rejected(): void
    {
        $red = User::factory()->create();
        $green = User::factory()->create();

        $game = Game::factory()->create([
            'status' => 'active',
            'current_turn_user_id' => $red->id,
            'turn_number' => 1,
            'phase' => 'moving',
            'dice_roll' => 3,
            'turn_deadline_at' => now()->addSeconds(15),
            'state_version' => 1,
        ]);

        GamePlayer::create([
            'game_id' => $game->id,
            'user_id' => $red->id,
            'color' => 'red',
            'pawn_positions' => [56, 56, 56, 56],
        ]);

        GamePlayer::create([
            'game_id' => $game->id,
            'user_id' => $green->id,
            'color' => 'green',
            'pawn_positions' => [-1, -1, -1, -1],
        ]);

        $this->expectException(InvalidGameStateException::class);
        $this->expectExceptionMessage('It is not your turn.');

        app(SkipTurn::class)->execute($game, $green, false, 1);
    }
}
