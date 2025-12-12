<?php
session_start();
require_once 'db.php';

// helper - get current user (guarded to avoid redeclare)
if (!function_exists('currentUser')) {
    function currentUser() {
        if (!isset($_SESSION['user'])) return null;
        return $_SESSION['user']; // ['id','username','role']
    }
}

// pagination params
$perPage = 5;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

// search
$search = isset($_GET['q']) ? trim($_GET['q']) : '';

// count total posts
if ($search !== '') {
    $like = "%{$search}%";
    $stmt = $mysqli->prepare("SELECT COUNT(*) FROM posts p LEFT JOIN users u ON p.user_id = u.id WHERE p.title LIKE ? OR p.content LIKE ?");
    $stmt->bind_param('ss', $like, $like);
} else {
    $stmt = $mysqli->prepare("SELECT COUNT(*) FROM posts");
}
$stmt->execute();
$stmt->bind_result($totalRows);
$stmt->fetch();
$stmt->close();

$totalPages = max(1, ceil($totalRows / $perPage));

// fetch posts with username (left join)
if ($search !== '') {
    $like = "%{$search}%";
    $stmt = $mysqli->prepare("SELECT p.id, p.title, p.content, p.created_at, u.username, p.user_id FROM posts p LEFT JOIN users u ON p.user_id = u.id WHERE p.title LIKE ? OR p.content LIKE ? ORDER BY p.id DESC LIMIT ?, ?");
    $stmt->bind_param('ssii', $like, $like, $offset, $perPage);
} else {
    $stmt = $mysqli->prepare("SELECT p.id, p.title, p.content, p.created_at, u.username, p.user_id FROM posts p LEFT JOIN users u ON p.user_id = u.id ORDER BY p.id DESC LIMIT ?, ?");
    $stmt->bind_param('ii', $offset, $perPage);
}
$stmt->execute();
$result = $stmt->get_result();
$posts = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$user = currentUser();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Blog Posts - Internship Task</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom">
  <div class="container">
    <a class="navbar-brand" href="index.php">Blog Posts</a>
    <div class="ms-auto">
      <?php if (!$user): ?>
        <a href="register.php" class="btn btn-outline-primary me-2">Register</a>
        <a href="login.php" class="btn btn-primary">Login</a>
      <?php else: ?>
        <span class="me-3">Logged in as: <strong><?=htmlspecialchars($user['username'])?></strong></span>
        <a href="add.php" class="btn btn-success me-2">Add New Post</a>
        <a href="logout.php" class="btn btn-outline-secondary">Logout</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="container py-4">
  <div class="row mb-3">
    <div class="col-md-8">
      <form class="d-flex" method="get" action="index.php">
        <input name="q" value="<?=htmlspecialchars($search)?>" class="form-control me-2" placeholder="Search title or content">
        <button class="btn btn-outline-secondary" type="submit">Search</button>
      </form>
    </div>
    <div class="col-md-4 text-end">
      <small class="text-muted">Total posts: <?=$totalRows?></small>
    </div>
  </div>

  <div class="card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-striped mb-0">
          <thead class="table-light">
            <tr>
              <th>Title</th>
              <th>Content</th>
              <th>Created</th>
              <th>Author</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($posts)): ?>
              <tr><td colspan="5" class="text-center py-4">No posts found.</td></tr>
            <?php else: foreach ($posts as $p): ?>
              <tr>
                <td><?=htmlspecialchars($p['title'])?></td>
                <td><?=nl2br(htmlspecialchars(strlen($p['content'])>150?substr($p['content'],0,150).'...':$p['content']))?></td>
                <td><?=htmlspecialchars($p['created_at'])?></td>
                <td><?=htmlspecialchars($p['username'] ?? 'Unknown')?></td>
                <td class="text-end">
                  <?php
                    $canEdit = false;
                    if ($user) {
                        if (($user['role'] ?? '') === 'admin' || (isset($user['id']) && (int)$user['id'] === (int)$p['user_id'])) {
                            $canEdit = true;
                        }
                    }
                  ?>
                  <?php if ($canEdit): ?>
                    <a class="btn btn-sm btn-primary" href="edit.php?id=<?=$p['id']?>">Edit</a>
                    <a class="btn btn-sm btn-danger" href="delete.php?id=<?=$p['id']?>" onclick="return confirm('Delete this post?')">Delete</a>
                  <?php else: ?>
                    <small class="text-muted">Login as admin to edit</small>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
  <nav class="mt-3" aria-label="Posts pagination">
    <ul class="pagination justify-content-center">

      <!-- Previous -->
      <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
        <a class="page-link" href="<?= ($page > 1) ? '?q='.urlencode($search).'&page='.($page-1) : '#' ?>" tabindex="-1">Previous</a>
      </li>

      <!-- Page numbers (sliding window) -->
      <?php
        $maxWindow = 7;
        $start = max(1, $page - intval($maxWindow/2));
        $end = min($totalPages, $start + $maxWindow - 1);
        if ($end - $start + 1 < $maxWindow) $start = max(1, $end - $maxWindow + 1);
        for ($i = $start; $i <= $end; $i++): ?>
        <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
          <a class="page-link" href="?q=<?=urlencode($search)?>&page=<?=$i?>"><?=$i?></a>
        </li>
      <?php endfor; ?>

      <!-- Next -->
      <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
        <a class="page-link" href="<?= ($page < $totalPages) ? '?q='.urlencode($search).'&page='.($page+1) : '#' ?>">Next</a>
      </li>

    </ul>
  </nav>
  <?php endif; ?>
</div>
</body>
</html>
