<?php
// Database connection with environment variable support
$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$db = getenv('DB_NAME') ?: 'meetnote_ai';

$mysqli = mysqli_init();
$mysqli->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
$mysqli->options(MYSQLI_INIT_COMMAND, "SET NAMES utf8mb4");
$mysqli->real_connect($host, $user, $pass, $db);

if ($mysqli->connect_errno) {
    die("Database connection failed: (" . $mysqli->connect_errno . ") " . $mysqli->connect_error . ".\nPlease ensure MySQL is running and the database '" . $db . "' is created.");
}

$conn = $mysqli;
?>
