<?php

namespace App\Services;

use Kreait\Firebase\Contract\Database;
use Kreait\Firebase\Database\Reference;

class FirebaseService
{
    public function __construct(private readonly Database $database) {}

    // -------------------------------------------------------
    // Room management
    // -------------------------------------------------------

    public function createRoom(
        int $gameId,
        string $roomId,
        float $stakeAmount,
        int $minPlayers = 2,
        int $maxPlayers = 4,
    ): void {
        $this->roomRef($roomId)->set([
            'meta' => [
                'game_id'              => $gameId,
                'status'               => 'waiting',
                'stake_amount'         => (float) $stakeAmount,
                'platform_fee_percent' => (float) config('ludo.platform_fee_percent', 18),
                'min_players'          => $minPlayers,
                'max_players'          => $maxPlayers,
                'can_start_at'         => null,
                'created_at'           => $this->timestamp(),
            ],
            'players' => [],
            'state'   => [
                'current_turn' => null,
                'turn_number'  => 0,
                'dice_roll'    => null,
                'phase'        => 'waiting',
            ],
            'pawns' => [],
            'moves' => [],
            'chat'  => [],
        ]);
    }

    public function addPlayerToRoom(string $roomId, int $userId, string $name, string $color): void
    {
        $this->roomRef($roomId)
            ->getChild("players/user_{$userId}")
            ->set([
                'user_id'      => $userId,
                'name'         => $name,
                'color'        => $color,
                'is_ready'     => false,
                'is_connected' => true,
                'last_seen'    => $this->timestamp(),
            ]);

        $this->roomRef($roomId)
            ->getChild("pawns/user_{$userId}")
            ->set([
                'p1' => -1,
                'p2' => -1,
                'p3' => -1,
                'p4' => -1,
            ]);
    }

    /**
     * Repair missing Firebase membership for a player already in MySQL.
     *
     * Existing player status and pawn positions are preserved. Missing player
     * or pawn records are initialized so reconnecting cannot reset a game.
     */
    public function ensurePlayerInRoom(string $roomId, int $userId, string $name, string $color): void
    {
        $playerRef = $this->roomRef($roomId)->getChild("players/user_{$userId}");
        $player = $playerRef->getValue();

        if ($player === null) {
            $playerRef->set([
                'user_id'      => $userId,
                'name'         => $name,
                'color'        => $color,
                'is_ready'     => false,
                'is_connected' => true,
                'last_seen'    => $this->timestamp(),
            ]);
        } else {
            $playerRef->update([
                'user_id'      => $userId,
                'name'         => $name,
                'color'        => $color,
                'is_connected' => true,
                'last_seen'    => $this->timestamp(),
            ]);
        }

        $pawnRef = $this->roomRef($roomId)->getChild("pawns/user_{$userId}");

        if ($pawnRef->getValue() === null) {
            $pawnRef->set([
                'p1' => -1,
                'p2' => -1,
                'p3' => -1,
                'p4' => -1,
            ]);
        }
    }

    public function removePlayerFromRoom(string $roomId, int $userId): void
    {
        $this->roomRef($roomId)
            ->getChild("players/user_{$userId}")
            ->remove();

        $this->roomRef($roomId)
            ->getChild("pawns/user_{$userId}")
            ->remove();
    }

    /**
     * Update player status in Firebase room (used during forfeit)
     */
    public function updatePlayerInRoom(string $roomId, int $userId, array $data): void
    {
        $this->roomRef($roomId)
            ->getChild("players/user_{$userId}")
            ->update($data);
    }

    public function setCanStartAt(string $roomId, ?int $canStartAtMs): void
    {
        $this->roomRef($roomId)
            ->getChild('meta/can_start_at')
            ->set($canStartAtMs);
    }

    public function startRoom(
        string $roomId,
        int $firstPlayerUserId,
        ?float $platformFee = null,
        ?int $turnDeadlineMs = null,
    ): void {
        $turnTimeoutMs = ((int) config('ludo.turn_timeout_seconds', 30)) * 1000;
        $deadlineMs = $turnDeadlineMs ?? ($this->timestamp() + $turnTimeoutMs);

        $updateData = [
            'meta/status'         => 'active',
            'meta/can_start_at'   => null,
            'state/phase'         => 'rolling',
            'state/current_turn'  => "user_{$firstPlayerUserId}",
            'state/turn_number'   => 1,
            'state/turn_deadline' => $deadlineMs,
        ];

        if ($platformFee !== null) {
            $updateData['meta/platform_fee'] = (float) $platformFee;
        }

        $this->roomRef($roomId)->update($updateData);
    }

    public function updateRoomStatus(string $roomId, string $status): void
    {
        $this->roomRef($roomId)->getChild('meta/status')->set($status);
    }

    public function deleteRoom(string $roomId): void
    {
        $this->roomRef($roomId)->remove();
    }

    // -------------------------------------------------------
    // Game state
    // -------------------------------------------------------

    public function setDiceRoll(string $roomId, int $roll): void
    {
        $this->roomRef($roomId)->update([
            'state/dice_roll' => $roll,
            'state/phase'     => 'moving',
        ]);
    }

    public function updatePawnPosition(string $roomId, int $userId, string $pawn, int $position): void
    {
        $this->roomRef($roomId)
            ->getChild("pawns/user_{$userId}/{$pawn}")
            ->set($position);
    }

    public function recordMove(
        string $roomId,
        int $userId,
        int $diceRoll,
        string $pawn,
        int $from,
        int $to
    ): void {
        $this->roomRef($roomId)
            ->getChild('moves')
            ->push([
                'user_id'   => $userId,
                'dice_roll' => $diceRoll,
                'pawn'      => $pawn,
                'from'      => $from,
                'to'        => $to,
                'timestamp' => $this->timestamp(),
            ]);
    }

    public function advanceTurn(
        string $roomId,
        int $nextPlayerUserId,
        int $turnNumber,
        ?int $turnDeadlineMs = null,
    ): void {
        $turnTimeoutMs = ((int) config('ludo.turn_timeout_seconds', 30)) * 1000;
        $deadlineMs = $turnDeadlineMs ?? ($this->timestamp() + $turnTimeoutMs);

        $this->roomRef($roomId)->update([
            'state/current_turn'  => "user_{$nextPlayerUserId}",
            'state/dice_roll'     => null,
            'state/phase'         => 'rolling',
            'state/turn_number'   => $turnNumber,
            'state/turn_deadline' => $deadlineMs,
        ]);
    }

    public function setWinner(string $roomId, int $userId): void
    {
        $this->roomRef($roomId)->update([
            'meta/status'  => 'finished',
            'state/phase'  => 'finished',
            'state/winner' => "user_{$userId}",
        ]);
    }

    // -------------------------------------------------------
    // Presence
    // -------------------------------------------------------

    public function setPlayerConnected(string $roomId, int $userId, bool $connected): void
    {
        $this->roomRef($roomId)->update([
            "players/user_{$userId}/is_connected" => $connected,
            "players/user_{$userId}/last_seen"    => $this->timestamp(),
        ]);
    }

    // -------------------------------------------------------
    // Chat
    // -------------------------------------------------------

    public function sendChatMessage(string $roomId, int $userId, string $name, string $message): void
    {
        $this->roomRef($roomId)
            ->getChild('chat')
            ->push([
                'user_id'   => $userId,
                'name'      => $name,
                'message'   => $message,
                'timestamp' => $this->timestamp(),
            ]);
    }

    // -------------------------------------------------------
    // Read
    // -------------------------------------------------------

    public function getRoom(string $roomId): ?array
    {
        $value = $this->roomRef($roomId)->getValue();
        return $value ? (array) $value : null;
    }

    public function getRoomState(string $roomId): ?array
    {
        $value = $this->roomRef($roomId)->getChild('state')->getValue();
        return $value ? (array) $value : null;
    }

    // -------------------------------------------------------
    // Helpers
    // -------------------------------------------------------

    private function roomRef(string $roomId): Reference
    {
        return $this->database->getReference("games/{$roomId}");
    }

    private function timestamp(): int
    {
        return now()->getTimestampMs();
    }
}
