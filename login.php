<?php
session_start();
require_once 'db.php';

$errors = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $errors[] = 'Username and password required';
    } else {
        $stmt = $mysqli->prepare("SELECT id, password, role FROM users WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->bind_result($id, $hash, $role);
        if ($stmt->fetch()) {
            if (password_verify($password, $hash)) {
                $_SESSION['user'] = ['id'=>$id, 'username'=>$username, 'role'=>$role];
                $stmt->close();
                header('Location: index.php');
                exit;
            } else {
                $errors[] = 'Invalid credentials';
            }
        } else {
            $errors[] = 'Invalid credentials';
        }
        $stmt->close();
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="card">
        <div class="card-body">
          <h4>Login</h4>
          <?php if ($errors): ?>
            <div class="alert alert-danger">
              <ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.htmlspecialchars($e).'</li>'; ?></ul>
            </div>
          <?php endif; ?>
          <form method="post">
            <div class="mb-3">
              <label class="form-label">Username</label>
              <input name="username" value="<?=htmlspecialchars($username)?>" class="form-control">
            </div>
            <div class="mb-3">
              <label class="form-label">Password</label>
              <input name="password" type="password" class="form-control">
            </div>
            <button class="btn btn-primary">Login</button>
            <a href="register.php" class="btn btn-link">Register</a>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
