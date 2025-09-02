<?php
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/lang.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Redirect to landing page if not trying to login
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_GET['login'])) {
    header("Location: landing.php");
    exit;
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $q = $conn->prepare("SELECT id,name,email,password,role,active FROM users WHERE email=? LIMIT 1");
    $q->bind_param("s", $email);
    $q->execute();
    $res = $q->get_result();
    if ($res && $res->num_rows === 1) {
        $u = $res->fetch_assoc();
        if (!$u['active']) {
            $error = "Account disabled by admin.";
        } elseif (password_verify($password, $u['password'])) {
            $_SESSION['user_id'] = $u['id'];
            header("Location: dashboard.php");
            exit;
        } else { $error = "Invalid credentials."; }
    } else { $error = "No account found."; }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title><?= t('app_name') ?> - <?= t('login') ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="container py-5">
  <div class="d-flex justify-content-end mb-3">
    <a href="?lang=en" class="btn btn-sm btn-outline-secondary me-2"><?= t('english') ?></a>
    <a href="?lang=sw" class="btn btn-sm btn-outline-secondary"><?= t('swahili') ?></a>
  </div>
  <h2 class="mb-3"><?= t('login') ?></h2>
  <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="post" class="mb-3">
    <input type="email" name="email" class="form-control mb-2" placeholder="<?= t('email') ?>" required>
    <input type="password" name="password" class="form-control mb-2" placeholder="<?= t('password') ?>" required>
    <button class="btn btn-primary w-100"><?= t('login') ?></button>
  </form>
  <a href="register.php"><?= t('register') ?></a>
</body>
</html>
