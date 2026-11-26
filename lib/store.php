<?php
require_once __DIR__ . '/onitama.php';

function store_player_color($game, $playerId) {
    if ((int) $game['blue_player_id'] === (int) $playerId) {
        return 'blue';
    }
    if ((int) $game['red_player_id'] === (int) $playerId) {
        return 'red';
    }
    return null;
}

function store_load_pieces(mysqli $mysqli, $gameId) {
    $stmt = $mysqli->prepare('SELECT id, color, kind, x, y, captured FROM pieces WHERE game_id = ? ORDER BY id');
    $stmt->bind_param('i', $gameId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    foreach ($rows as &$row) {
        $row['id'] = (int) $row['id'];
        $row['x'] = (int) $row['x'];
        $row['y'] = (int) $row['y'];
        $row['captured'] = (int) $row['captured'];
    }
    return $rows;
}

function store_load_hands(mysqli $mysqli, $gameId) {
    $stmt = $mysqli->prepare('SELECT color, card_name FROM game_hands WHERE game_id = ? ORDER BY card_name');
    $stmt->bind_param('i', $gameId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $hands = ['blue' => [], 'red' => []];
    foreach ($rows as $row) {
        $hands[$row['color']][] = $row['card_name'];
    }
    return $hands;
}

function store_board(array $pieces) {
    $board = array_fill(0, 5, array_fill(0, 5, null));
    foreach ($pieces as $piece) {
        if ($piece['captured']) {
            continue;
        }
        $mark = ($piece['color'] === 'blue' ? 'B' : 'R') . ($piece['kind'] === 'master' ? 'M' : 'S');
        $board[$piece['y']][$piece['x']] = $mark;
    }
    return $board;
}

function store_public_state(mysqli $mysqli, $gameId, $viewerId = null) {
    $stmt = $mysqli->prepare('SELECT * FROM games WHERE id = ?');
    $stmt->bind_param('i', $gameId);
    $stmt->execute();
    $game = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$game) {
        return null;
    }
    $pieces = store_load_pieces($mysqli, $gameId);
    $hands = store_load_hands($mysqli, $gameId);
    $you = $viewerId ? store_player_color($game, $viewerId) : null;
    $legal = [];
    if ($game['status'] === 'active') {
        $legal = onitama_legal_moves($pieces, $game['current_turn'], $hands[$game['current_turn']]);
    }
    return [
        'id' => (int) $game['id'],
        'status' => $game['status'],
        'turn' => $game['current_turn'],
        'you' => $you,
        'your_turn' => $you !== null && $you === $game['current_turn'] && $game['status'] === 'active',
        'winner' => $game['winner_color'],
        'win_reason' => $game['win_reason'],
        'side_card' => $game['side_card'],
        'hands' => $hands,
        'board' => store_board($pieces),
        'pieces' => array_values(array_map(function ($piece) {
            return [
                'color' => $piece['color'],
                'kind' => $piece['kind'],
                'x' => $piece['x'],
                'y' => $piece['y'],
                'captured' => (bool) $piece['captured'],
            ];
        }, $pieces)),
        'legal_moves' => $legal,
        'cards' => onitama_cards(),
    ];
}

function store_create_game(mysqli $mysqli, $playerId) {
    $deal = onitama_deal();
    $mysqli->begin_transaction();
    $start = $deal['start'];
    $sideCard = $deal['side'];
    $stmt = $mysqli->prepare('INSERT INTO games (status, blue_player_id, current_turn, side_card) VALUES ("waiting", ?, ?, ?)');
    $stmt->bind_param('iss', $playerId, $start, $sideCard);
    $stmt->execute();
    $gameId = $stmt->insert_id;
    $stmt->close();

    $handStmt = $mysqli->prepare('INSERT INTO game_hands (game_id, color, card_name) VALUES (?, ?, ?)');
    foreach (['blue' => $deal['blue'], 'red' => $deal['red']] as $color => $cards) {
        foreach ($cards as $card) {
            $handColor = $color;
            $handCard = $card;
            $handStmt->bind_param('iss', $gameId, $handColor, $handCard);
            $handStmt->execute();
        }
    }
    $handStmt->close();

    $pieceStmt = $mysqli->prepare('INSERT INTO pieces (game_id, color, kind, x, y) VALUES (?, ?, ?, ?, ?)');
    foreach (onitama_initial_pieces() as $piece) {
        $pieceColor = $piece['color'];
        $pieceKind = $piece['kind'];
        $pieceX = $piece['x'];
        $pieceY = $piece['y'];
        $pieceStmt->bind_param('issii', $gameId, $pieceColor, $pieceKind, $pieceX, $pieceY);
        $pieceStmt->execute();
    }
    $pieceStmt->close();
    $mysqli->commit();
    return (int) $gameId;
}

function store_join_game(mysqli $mysqli, $gameId, $playerId) {
    $mysqli->begin_transaction();
    $stmt = $mysqli->prepare('SELECT * FROM games WHERE id = ? FOR UPDATE');
    $stmt->bind_param('i', $gameId);
    $stmt->execute();
    $game = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$game) {
        $mysqli->rollback();
        return 'Το παιχνίδι δεν υπάρχει';
    }
    if ((int) $game['blue_player_id'] === (int) $playerId || (int) $game['red_player_id'] === (int) $playerId) {
        $mysqli->commit();
        return null;
    }
    if ($game['status'] !== 'waiting' || $game['red_player_id']) {
        $mysqli->rollback();
        return 'Το παιχνίδι δεν δέχεται δεύτερο παίκτη';
    }
    $upd = $mysqli->prepare('UPDATE games SET red_player_id = ?, status = "active" WHERE id = ?');
    $upd->bind_param('ii', $playerId, $gameId);
    $upd->execute();
    $upd->close();
    $mysqli->commit();
    return null;
}

function store_finish(mysqli $mysqli, $gameId, $winner, $reason) {
    $stmt = $mysqli->prepare('UPDATE games SET status = "finished", winner_color = ?, win_reason = ? WHERE id = ?');
    $stmt->bind_param('ssi', $winner, $reason, $gameId);
    $stmt->execute();
    $stmt->close();
}

function store_move(mysqli $mysqli, $gameId, array $player, $card, $fromX, $fromY, $toX, $toY) {
    $mysqli->begin_transaction();
    $stmt = $mysqli->prepare('SELECT * FROM games WHERE id = ? FOR UPDATE');
    $stmt->bind_param('i', $gameId);
    $stmt->execute();
    $game = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$game) {
        $mysqli->rollback();
        return 'Το παιχνίδι δεν υπάρχει';
    }
    if ($game['status'] !== 'active') {
        $mysqli->rollback();
        return 'Το παιχνίδι δεν είναι σε εξέλιξη';
    }
    $color = store_player_color($game, $player['id']);
    if ($color === null) {
        $mysqli->rollback();
        return 'Δεν συμμετέχεις σε αυτό το παιχνίδι';
    }
    if ($color !== $game['current_turn']) {
        $mysqli->rollback();
        return 'Δεν είναι η σειρά σου';
    }

    $pieces = store_load_pieces($mysqli, $gameId);
    $hands = store_load_hands($mysqli, $gameId);
    if (!in_array($card, $hands[$color], true)) {
        $mysqli->rollback();
        return 'Δεν έχεις αυτή την κάρτα';
    }

    $legal = onitama_legal_moves($pieces, $color, [$card]);
    $chosen = null;
    foreach ($legal as $move) {
        if ($move['from_x'] === $fromX && $move['from_y'] === $fromY && $move['to_x'] === $toX && $move['to_y'] === $toY) {
            $chosen = $move;
            break;
        }
    }
    if ($chosen === null) {
        $mysqli->rollback();
        return 'Παράνομη κίνηση';
    }

    $fromIndex = onitama_piece_at($pieces, $fromX, $fromY);
    $mover = $pieces[$fromIndex];
    $targetIndex = onitama_piece_at($pieces, $toX, $toY);
    $captured = $targetIndex === null ? null : $pieces[$targetIndex];
    $capturedId = $captured ? $captured['id'] : null;

    if ($captured) {
        $cap = $mysqli->prepare('UPDATE pieces SET captured = 1 WHERE id = ?');
        $cap->bind_param('i', $capturedId);
        $cap->execute();
        $cap->close();
    }
    $movePiece = $mysqli->prepare('UPDATE pieces SET x = ?, y = ? WHERE id = ?');
    $pieceId = $mover['id'];
    $movePiece->bind_param('iii', $toX, $toY, $pieceId);
    $movePiece->execute();
    $movePiece->close();

    $playerId = (int) $player['id'];
    if ($capturedId === null) {
        $log = $mysqli->prepare('INSERT INTO moves (game_id, player_id, card_name, from_x, from_y, to_x, to_y) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $log->bind_param('iisiiii', $gameId, $playerId, $card, $fromX, $fromY, $toX, $toY);
    } else {
        $log = $mysqli->prepare('INSERT INTO moves (game_id, player_id, card_name, from_x, from_y, to_x, to_y, captured_piece_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $log->bind_param('iisiiiii', $gameId, $playerId, $card, $fromX, $fromY, $toX, $toY, $capturedId);
    }
    $log->execute();
    $log->close();

    $reason = onitama_win_reason($mover, $captured, $toX, $toY);
    if ($reason) {
        store_finish($mysqli, $gameId, $color, $reason);
        $mysqli->commit();
        return null;
    }

    $drop = $mysqli->prepare('DELETE FROM game_hands WHERE game_id = ? AND card_name = ?');
    $drop->bind_param('is', $gameId, $card);
    $drop->execute();
    $drop->close();
    $give = $mysqli->prepare('INSERT INTO game_hands (game_id, color, card_name) VALUES (?, ?, ?)');
    $side = $game['side_card'];
    $give->bind_param('iss', $gameId, $color, $side);
    $give->execute();
    $give->close();
    $swap = $mysqli->prepare('UPDATE games SET side_card = ? WHERE id = ?');
    $swap->bind_param('si', $card, $gameId);
    $swap->execute();
    $swap->close();

    $next = $color === 'blue' ? 'red' : 'blue';
    $pieces = store_load_pieces($mysqli, $gameId);
    $hands = store_load_hands($mysqli, $gameId);
    if (count(onitama_legal_moves($pieces, $next, $hands[$next])) === 0) {
        store_finish($mysqli, $gameId, $color, 'deadlock');
        $mysqli->commit();
        return null;
    }

    $turn = $mysqli->prepare('UPDATE games SET current_turn = ? WHERE id = ?');
    $turn->bind_param('si', $next, $gameId);
    $turn->execute();
    $turn->close();
    $mysqli->commit();
    return null;
}
