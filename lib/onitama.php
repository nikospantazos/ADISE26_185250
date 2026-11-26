<?php

function onitama_cards() {
    return [
        'tiger' => ['stamp' => 'blue', 'moves' => [[0, 2], [0, -1]]],
        'dragon' => ['stamp' => 'red', 'moves' => [[-2, 1], [2, 1], [-1, -1], [1, -1]]],
        'frog' => ['stamp' => 'red', 'moves' => [[-1, 1], [-2, 0], [1, -1]]],
        'rabbit' => ['stamp' => 'blue', 'moves' => [[1, 1], [2, 0], [-1, -1]]],
        'crab' => ['stamp' => 'blue', 'moves' => [[0, 1], [-2, 0], [2, 0]]],
        'elephant' => ['stamp' => 'red', 'moves' => [[-1, 1], [1, 1], [-1, 0], [1, 0]]],
        'goose' => ['stamp' => 'blue', 'moves' => [[-1, 1], [-1, 0], [1, 0], [1, -1]]],
        'rooster' => ['stamp' => 'red', 'moves' => [[1, 1], [1, 0], [-1, 0], [-1, -1]]],
        'monkey' => ['stamp' => 'blue', 'moves' => [[-1, 1], [1, 1], [-1, -1], [1, -1]]],
        'mantis' => ['stamp' => 'red', 'moves' => [[-1, 1], [1, 1], [0, -1]]],
        'horse' => ['stamp' => 'red', 'moves' => [[-1, 0], [0, 1], [0, -1]]],
        'ox' => ['stamp' => 'blue', 'moves' => [[1, 0], [0, 1], [0, -1]]],
        'crane' => ['stamp' => 'blue', 'moves' => [[0, 1], [-1, -1], [1, -1]]],
        'boar' => ['stamp' => 'red', 'moves' => [[0, 1], [-1, 0], [1, 0]]],
        'eel' => ['stamp' => 'blue', 'moves' => [[-1, 1], [-1, -1], [1, 0]]],
        'cobra' => ['stamp' => 'red', 'moves' => [[1, 1], [1, -1], [-1, 0]]],
    ];
}

function onitama_destination($color, $x, $y, $dx, $dy) {
    if ($color === 'blue') {
        return [$x + $dx, $y - $dy];
    }
    return [$x - $dx, $y + $dy];
}

function onitama_on_board($x, $y) {
    return $x >= 0 && $x <= 4 && $y >= 0 && $y <= 4;
}

function onitama_temple($color) {
    return $color === 'blue' ? [2, 4] : [2, 0];
}

function onitama_initial_pieces() {
    $pieces = [];
    foreach ([[0, 4], [1, 4], [3, 4], [4, 4]] as $sq) {
        $pieces[] = ['color' => 'blue', 'kind' => 'student', 'x' => $sq[0], 'y' => $sq[1], 'captured' => 0];
    }
    $pieces[] = ['color' => 'blue', 'kind' => 'master', 'x' => 2, 'y' => 4, 'captured' => 0];
    foreach ([[0, 0], [1, 0], [3, 0], [4, 0]] as $sq) {
        $pieces[] = ['color' => 'red', 'kind' => 'student', 'x' => $sq[0], 'y' => $sq[1], 'captured' => 0];
    }
    $pieces[] = ['color' => 'red', 'kind' => 'master', 'x' => 2, 'y' => 0, 'captured' => 0];
    return $pieces;
}

function onitama_piece_at(array $pieces, $x, $y) {
    foreach ($pieces as $i => $piece) {
        if (!$piece['captured'] && (int) $piece['x'] === (int) $x && (int) $piece['y'] === (int) $y) {
            return $i;
        }
    }
    return null;
}

function onitama_legal_moves(array $pieces, $color, array $hand) {
    $cards = onitama_cards();
    $moves = [];
    foreach ($pieces as $piece) {
        if ($piece['captured'] || $piece['color'] !== $color) {
            continue;
        }
        foreach ($hand as $cardName) {
            if (!isset($cards[$cardName])) {
                continue;
            }
            foreach ($cards[$cardName]['moves'] as $delta) {
                [$tx, $ty] = onitama_destination($color, (int) $piece['x'], (int) $piece['y'], $delta[0], $delta[1]);
                if (!onitama_on_board($tx, $ty)) {
                    continue;
                }
                $occupant = onitama_piece_at($pieces, $tx, $ty);
                if ($occupant !== null && $pieces[$occupant]['color'] === $color) {
                    continue;
                }
                $moves[] = [
                    'card' => $cardName,
                    'from_x' => (int) $piece['x'],
                    'from_y' => (int) $piece['y'],
                    'to_x' => $tx,
                    'to_y' => $ty,
                    'captures' => $occupant !== null,
                ];
            }
        }
    }
    return $moves;
}

function onitama_win_reason(array $mover, $capturedPiece, $toX, $toY) {
    if ($capturedPiece && $capturedPiece['kind'] === 'master') {
        return 'way_of_the_stone';
    }
    if ($mover['kind'] === 'master') {
        $enemy = $mover['color'] === 'blue' ? 'red' : 'blue';
        $temple = onitama_temple($enemy);
        if ((int) $toX === $temple[0] && (int) $toY === $temple[1]) {
            return 'way_of_the_stream';
        }
    }
    return null;
}

function onitama_deal() {
    $names = array_keys(onitama_cards());
    shuffle($names);
    $side = $names[4];
    return [
        'blue' => [$names[0], $names[1]],
        'red' => [$names[2], $names[3]],
        'side' => $side,
        'start' => onitama_cards()[$side]['stamp'],
    ];
}
