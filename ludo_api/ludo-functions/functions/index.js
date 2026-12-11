/**
 * Legacy RTDB-mutating Cloud Functions (handleDiceRollRequest, handleTurnTimeout,
 * handlePlayerDisconnect, handleGameFinished) have been removed.
 *
 * Game state, dice rolls, pawn moves, turn transitions, and escrow settlement
 * are strictly server-authoritative in Laravel (MySQL + Firebase Admin SDK).
 * Having Cloud Functions mutate RTDB independently caused turn/phase desync
 * between Firebase RTDB and MySQL.
 */
module.exports = {};
