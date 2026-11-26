<?php
require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/store.php';

$player = auth_player();
$gameId = (int) ($_GET['id'] ?? body()['game_id'] ?? 0);
if ($gameId <= 0) {
    json_out(['ok' => false, 'error' => 'Λείπει το id'], 400);
}
$state = store_public_state(db(), $gameId, (int) $player['id']);
if (!$state) {
    json_out(['ok' => false, 'error' => 'Το παιχνίδι δεν υπάρχει'], 404);
}
json_out(['ok' => true, 'game' => $state]);
