<?php
require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/store.php';

$player = auth_player();
$gameId = store_create_game(db(), (int) $player['id']);
json_out(['ok' => true, 'game' => store_public_state(db(), $gameId, (int) $player['id'])]);
