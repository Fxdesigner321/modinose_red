<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('/index.php');
$errors = []; $old = ['username' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old = ['username' => trim($_POST['username'] ?? ''), 'email' => trim($_POST['email'] ?? '')];
    $pw = $_POST['password'] ?? '';
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $old['username'])) $errors[] = 'Username: 3-30 letters, numbers or underscores.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($pw) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($pw !== ($_POST['password2'] ?? '')) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        $c = db()->prepare('SELECT 1 FROM users WHERE username = ? OR email = ?');
        $c->execute([$old['username'], $old['email']]);
        if ($c->fetch()) $errors[] = 'Username or email is already registered.';
    }
    if (!$errors) {
        $pdo = db(); $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO users (username,email,password_hash) VALUES (?,?,?)')
            ->execute([$old['username'], $old['email'], password_hash($pw, PASSWORD_DEFAULT)]);
        $uid = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO user_profiles (user_id, display_name) VALUES (?,?)')->execute([$uid, $old['username']]);
        $pdo->commit();
        session_regenerate_id(true);
        $_SESSION['uid'] = $uid;
        flash('Welcome to MODINOSE RED. Add your first vehicle to get started.');
        redirect('/modules/garage/');
    }
}
?><!DOCTYPE html><html lang="en" data-bs-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Register · MODINOSE RED</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600&family=Barlow+Condensed:ital,wght@1,800&display=swap" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/modinose.css" rel="stylesheet"></head>
<body><div class="auth-wrap"><div class="auth-card">
<div class="auth-logo"><img src="<?= BASE_URL ?>/assets/images/logo.jpg" alt="MODINOSE RED"></div>
<div class="mr-card">
<h2 class="mb-3">Create account</h2>
<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
<form method="post"><?= csrf_field() ?>
<div class="mb-3"><label class="form-label">Username</label><input name="username" class="form-control" value="<?= e($old['username']) ?>" required></div>
<div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required></div>
<div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" minlength="8" required></div>
<div class="mb-3"><label class="form-label">Confirm password</label><input type="password" name="password2" class="form-control" required></div>
<button class="btn btn-red w-100">Register</button></form>
<p class="text-muted mt-3 mb-0 small">Already registered? <a href="login.php" class="text-white">Log in</a></p>
</div></div></div></body></html>
