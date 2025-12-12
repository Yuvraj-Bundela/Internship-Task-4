<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

// helper to check if logged in
function isLogged() {
    return isset($_SESSION['user']);
}
function isAdmin() {
    return (isLogged() && ($_SESSION['user']['role'] ?? '') === 'admin');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Internship Blog</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
  <div class="container">
    <h1><a href="index.php">Blog Posts</a></h1>
    <nav>
      <?php if(isLogged()): ?>
        <span class="nav-user">Logged in as: <?php echo e($_SESSION['user']['username']); ?></span>
        <a href="add.php">Add New Post</a>
        <?php if(isAdmin()): ?><a href="index.php">Admin</a><?php endif; ?>
        <a class="btn-logout" href="logout.php">Logout</a>
      <?php else: ?>
        <a href="register.php">Register</a>
        <a href="login.php">Login</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container">
