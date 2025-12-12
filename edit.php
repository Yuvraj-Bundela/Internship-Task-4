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
// load post
$stmt = $mysqli->prepare("SELECT id, title, content, user_id FROM posts WHERE id=?");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$post = $res->fetch_assoc();
$stmt->close();
if (!$post) { header('Location: index.php'); exit; }
// only admin or owner
if ($user['role'] !== 'admin' && $user['id'] != $post['user_id']) {
    die('Forbidden');
}

$errors = [];
$title = $post['title'];
$content = $post['content'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    if ($title === '') $errors[] = 'Title required';
    if ($content === '') $errors[] = 'Content required';
    if (empty($errors)) {
        $stmt = $mysqli->prepare("UPDATE posts SET title=?, content=? WHERE id=?");
        $stmt->bind_param('ssi', $title, $content, $id);
        if ($stmt->execute()) {
            $stmt->close();
            header('Location: index.php');
            exit;
        } else {
            $errors[] = 'DB error: ' . $mysqli->error;
            $stmt->close();
        }
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Edit Post</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="card">
    <div class="card-body">
      <h3>Edit Post</h3>
      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <ul class="mb-0">
            <?php foreach ($errors as $e) echo '<li>'.htmlspecialchars($e).'</li>'; ?>
          </ul>
        </div>
      <?php endif; ?>
      <form method="post">
        <div class="mb-3">
          <label class="form-label">Title</label>
          <input name="title" class="form-control" value="<?=htmlspecialchars($title)?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Content</label>
          <textarea name="content" rows="6" class="form-control"><?=htmlspecialchars($content)?></textarea>
        </div>
        <button class="btn btn-primary">Update</button>
        <a href="index.php" class="btn btn-link">Cancel</a>
      </form>
    </div>
  </div>
</div>
</body>
</html>
