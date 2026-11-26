<?php
require_once __DIR__ . '/../lib/onitama.php';

$failed = 0;

function expect($label, $condition) {
    global $failed;
    if ($condition) {
        echo "OK  $label\n";
        return;
    }
    $failed++;
    echo "FAIL $label\n";
}

$blueTiger = onitama_destination('blue', 2, 4, 0, 2);
expect('blue tiger forward', $blueTiger === [2, 2]);

$redTiger = onitama_destination('red', 2, 0, 0, 2);
expect('red tiger forward is mirrored', $redTiger === [2, 2]);

$pieces = onitama_initial_pieces();
expect('ten pieces', count($pieces) === 10);
expect('blue master starts on temple', onitama_piece_at($pieces, 2, 4) !== null);

$hand = ['tiger'];
$moves = onitama_legal_moves($pieces, 'blue', $hand);
$forward = null;
foreach ($moves as $move) {
    if ($move['from_x'] === 2 && $move['from_y'] === 4 && $move['to_x'] === 2 && $move['to_y'] === 2) {
        $forward = $move;
    }
}
expect('master can jump two squares with tiger', $forward !== null);

$blocked = onitama_legal_moves($pieces, 'blue', ['crab']);
$sideIntoFriend = false;
foreach ($blocked as $move) {
    if ($move['from_x'] === 2 && $move['from_y'] === 4 && ($move['to_x'] === 0 || $move['to_x'] === 4)) {
        $sideIntoFriend = true;
    }
}
expect('crab side steps from master stay on board only if empty', !$sideIntoFriend);

$winStone = onitama_win_reason(
    ['color' => 'blue', 'kind' => 'student'],
    ['color' => 'red', 'kind' => 'master'],
    2,
    0
);
expect('capturing the master is way of the stone', $winStone === 'way_of_the_stone');

$winStream = onitama_win_reason(
    ['color' => 'blue', 'kind' => 'master'],
    null,
    2,
    0
);
expect('master on the enemy temple is way of the stream', $winStream === 'way_of_the_stream');

$empty = [];
expect('no pieces means no moves', count(onitama_legal_moves($empty, 'blue', ['tiger', 'crab'])) === 0);
expect('sixteen cards', count(onitama_cards()) === 16);

if ($failed > 0) {
    echo "$failed failed\n";
    exit(1);
}
echo "all passed\n";
