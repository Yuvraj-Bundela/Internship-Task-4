<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$user = $_SESSION['user'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: index.php');
    exit;
}
// verify ownership or admin
$stmt = $mysqli->prepare("SELECT user_id FROM posts WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->bind_result($owner);
$stmt->fetch();
$stmt->close();
if (!$owner) {
    header('Location: index.php');
    exit;
}
if ($user['role'] !== 'admin' && $user['id'] != $owner) {
    die('Forbidden');
}

$stmt = $mysqli->prepare("DELETE FROM posts WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();
header('Location: index.php');
exit;
