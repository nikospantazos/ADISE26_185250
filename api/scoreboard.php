<?php
require_once __DIR__ . '/../lib/bootstrap.php';

$mysqli = db();
$result = $mysqli->query(
    'SELECT p.username,
        SUM(CASE
            WHEN (g.winner_color = "blue" AND g.blue_player_id = p.id)
              OR (g.winner_color = "red" AND g.red_player_id = p.id)
            THEN 1 ELSE 0 END) AS wins,
        SUM(CASE
            WHEN g.status = "finished" AND (
                (g.winner_color = "blue" AND g.red_player_id = p.id)
                OR (g.winner_color = "red" AND g.blue_player_id = p.id)
            ) THEN 1 ELSE 0 END) AS losses
     FROM players p
     LEFT JOIN games g
       ON g.status = "finished" AND (g.blue_player_id = p.id OR g.red_player_id = p.id)
     GROUP BY p.id, p.username
     ORDER BY wins DESC, p.username'
);
$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = [
        'username' => $row['username'],
        'wins' => (int) $row['wins'],
        'losses' => (int) $row['losses'],
    ];
}
json_out(['ok' => true, 'scoreboard' => $rows]);
