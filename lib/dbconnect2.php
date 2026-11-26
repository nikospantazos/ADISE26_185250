<?php
$host = 'localhost';
$db = 'adise26_185250';
require_once __DIR__ . '/db_upass.php';

$user = $DB_USER;
$pass = $DB_PASS;

if (gethostname() == 'users.iee.ihu.gr') {
    $mysqli = new mysqli($host, $user, $pass, $db, null, '/home/staff/asidirop/mysql/run/mysql.sock');
} else {
    $mysqli = new mysqli($host, $user, $pass, $db);
}

if ($mysqli->connect_errno) {
    $DB_CONNECT_ERROR = '(' . $mysqli->connect_errno . ') ' . $mysqli->connect_error;
} else {
    $mysqli->set_charset('utf8');
    $DB_CONNECT_ERROR = null;
}
