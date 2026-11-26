<?php
require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/store.php';

$player = auth_player();
$gameId = (int) (body()['game_id'] ?? 0);
if ($gameId <= 0) {
    json_out(['ok' => false, 'error' => 'Λείπει το game_id'], 400);
}
$error = store_join_game(db(), $gameId, (int) $player['id']);
if ($error) {
    json_out(['ok' => false, 'error' => $error], 400);
}
json_out(['ok' => true, 'game' => store_public_state(db(), $gameId, (int) $player['id'])]);
