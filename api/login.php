<?php
require_once __DIR__ . '/../lib/bootstrap.php';

$input = body();
$username = trim($input['username'] ?? '');
if ($username === '' || !preg_match('/^[A-Za-z0-9_]{2,32}$/', $username)) {
    json_out(['ok' => false, 'error' => 'Το username πρέπει να έχει 2-32 λατινικούς χαρακτήρες, αριθμούς ή _'], 400);
}

$mysqli = db();
$stmt = $mysqli->prepare('SELECT id, username, token FROM players WHERE username = ?');
$stmt->bind_param('s', $username);
$stmt->execute();
$player = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$player) {
    $token = bin2hex(random_bytes(32));
    $ins = $mysqli->prepare('INSERT INTO players (username, token) VALUES (?, ?)');
    $ins->bind_param('ss', $username, $token);
    $ins->execute();
    $player = ['id' => $ins->insert_id, 'username' => $username, 'token' => $token];
    $ins->close();
}

json_out([
    'ok' => true,
    'player_id' => (int) $player['id'],
    'username' => $player['username'],
    'token' => $player['token'],
]);
