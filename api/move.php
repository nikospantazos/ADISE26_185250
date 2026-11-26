<?php
require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/store.php';

$player = auth_player();
$input = body();
$gameId = (int) ($input['game_id'] ?? 0);
$card = strtolower(trim($input['card'] ?? ''));
foreach (['from_x', 'from_y', 'to_x', 'to_y'] as $key) {
    if (!isset($input[$key]) || !is_numeric($input[$key])) {
        json_out(['ok' => false, 'error' => 'Λείπουν οι συντεταγμένες'], 400);
    }
}
if ($gameId <= 0 || $card === '') {
    json_out(['ok' => false, 'error' => 'Λείπει game_id ή card'], 400);
}
$error = store_move(
    db(),
    $gameId,
    $player,
    $card,
    (int) $input['from_x'],
    (int) $input['from_y'],
    (int) $input['to_x'],
    (int) $input['to_y']
);
if ($error) {
    json_out(['ok' => false, 'error' => $error], 400);
}
json_out(['ok' => true, 'game' => store_public_state(db(), $gameId, (int) $player['id'])]);
