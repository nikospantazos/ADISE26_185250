<?php
require_once __DIR__ . '/../lib/bootstrap.php';

$player = auth_player();
$mysqli = db();
$playerId = (int) $player['id'];
$stmt = $mysqli->prepare(
    'SELECT g.id, g.status, g.current_turn, g.winner_color,
            bp.username AS blue_username, rp.username AS red_username
     FROM games g
     LEFT JOIN players bp ON bp.id = g.blue_player_id
     LEFT JOIN players rp ON rp.id = g.red_player_id
     WHERE g.status = "waiting" OR g.blue_player_id = ? OR g.red_player_id = ?
     ORDER BY g.id DESC'
);
$stmt->bind_param('ii', $playerId, $playerId);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
foreach ($rows as &$row) {
    $row['id'] = (int) $row['id'];
}
json_out(['ok' => true, 'games' => $rows]);
