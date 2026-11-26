<?php
require_once __DIR__ . '/dbconnect2.php';

function body() {
    static $parsed = null;
    if ($parsed === null) {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw ?: '', true);
        $parsed = is_array($data) ? $data : [];
    }
    return $parsed;
}

function json_out($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function db() {
    global $mysqli, $DB_CONNECT_ERROR;
    if (!empty($DB_CONNECT_ERROR) || !($mysqli instanceof mysqli)) {
        json_out(['ok' => false, 'error' => 'Database connection failed', 'detail' => $DB_CONNECT_ERROR], 500);
    }
    return $mysqli;
}

function request_token() {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/Bearer\s+(\S+)/i', $header, $match)) {
        return $match[1];
    }
    $input = body();
    if (!empty($input['token'])) {
        return $input['token'];
    }
    if (!empty($_GET['token'])) {
        return $_GET['token'];
    }
    return null;
}

function auth_player() {
    $token = request_token();
    if (!$token) {
        json_out(['ok' => false, 'error' => 'Λείπει το token'], 401);
    }
    $mysqli = db();
    $stmt = $mysqli->prepare('SELECT id, username, token FROM players WHERE token = ?');
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $player = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$player) {
        json_out(['ok' => false, 'error' => 'Άγνωστο token'], 401);
    }
    return $player;
}
