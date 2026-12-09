<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('/index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = trim($_POST['identity'] ?? '');
    $s = db()->prepare('SELECT id, password_hash FROM users WHERE username = ? OR email = ?');
    $s->execute([$id, $id]);
    $u = $s->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = $u['id'];
        redirect('/index.php');
    }
    $error = 'Invalid username/email or password.';
}
$title = 'Log in';
?><!DOCTYPE html><html lang="en" data-bs-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Log in · MODINOSE RED</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600&family=Barlow+Condensed:ital,wght@1,800&display=swap" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/modinose.css" rel="stylesheet"></head>
<body><div class="auth-wrap"><div class="auth-card">
<div class="auth-logo"><img src="<?= BASE_URL ?>/assets/images/logo.jpg" alt="MODINOSE RED"></div>
<div class="mr-card">
<h2 class="mb-3">Log in</h2>
<?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
<div class="mb-3"><label class="form-label">Username or email</label><input name="identity" class="form-control" required autofocus></div>
<div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
<button class="btn btn-red w-100">Log in</button></form>
<p class="text-muted mt-3 mb-0 small">New here? <a href="register.php" class="text-white">Create an account</a></p>
</div></div></div></body></html>
