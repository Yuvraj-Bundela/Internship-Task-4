<?php
// db.php - mysqli connection (single file)
$host = 'localhost';
$db   = 'blog';
$user = 'root';
$pass = ''; // if you have a MySQL root password put it here

$mysqli = new mysqli($host, $user, $pass, $db);
if ($mysqli->connect_errno) {
    die("DB connection failed: " . $mysqli->connect_error);
}
// set charset
$mysqli->set_charset('utf8mb4');
