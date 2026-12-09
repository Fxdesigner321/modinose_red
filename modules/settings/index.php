<?php
$pageTitle = 'Settings'; $active = 'settings';
require_once __DIR__ . '/../../includes/auth.php';
require_login(); $user = current_user(); $pdo = db(); $uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? '';
    try {
        if ($act === 'profile') {
            $old = $pdo->prepare('SELECT avatar_path,cover_path FROM user_profiles WHERE user_id=?'); $old->execute([$uid]); $o = $old->fetch() ?: [];
            $av = !empty($_FILES['avatar']['name']) ? save_image($_FILES['avatar'], 'profiles') : null;
            $cv = !empty($_FILES['cover']['name']) ? save_image($_FILES['cover'], 'profiles') : null;
            $pdo->prepare('INSERT INTO user_profiles (user_id,display_name,bio,location,avatar_path,cover_path) VALUES (?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE display_name=VALUES(display_name),bio=VALUES(bio),location=VALUES(location),avatar_path=VALUES(avatar_path),cover_path=VALUES(cover_path)')
                ->execute([$uid, mb_substr(trim($_POST['display_name'] ?? ''), 0, 60) ?: null, mb_substr(trim($_POST['bio'] ?? ''), 0, 500) ?: null,
                    mb_substr(trim($_POST['location'] ?? ''), 0, 100) ?: null, $av ?: ($o['avatar_path'] ?? null), $cv ?: ($o['cover_path'] ?? null)]);
            if ($av && !empty($o['avatar_path'])) @unlink(__DIR__ . '/../../' . $o['avatar_path']);
            if ($cv && !empty($o['cover_path'])) @unlink(__DIR__ . '/../../' . $o['cover_path']);
            $pdo->prepare('INSERT INTO user_preferences (user_id,favorite_brands) VALUES (?,?) ON DUPLICATE KEY UPDATE favorite_brands=VALUES(favorite_brands)')
                ->execute([$uid, mb_substr(trim($_POST['favorite_brands'] ?? ''), 0, 200) ?: null]);
            flash('Profile updated.');
        } elseif ($act === 'password') {
            $s = $pdo->prepare('SELECT password_hash FROM users WHERE id=?'); $s->execute([$uid]);
            if (!password_verify($_POST['current'] ?? '', $s->fetchColumn())) throw new RuntimeException('Current password is incorrect.');
            if (strlen($_POST['new'] ?? '') < 8) throw new RuntimeException('New password must be at least 8 characters.');
            if (($_POST['new'] ?? '') !== ($_POST['new2'] ?? '')) throw new RuntimeException('New passwords do not match.');
            $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $uid]);
            session_regenerate_id(true); flash('Password changed.');
        } elseif ($act === 'prefs') {
            $b = fn($k) => isset($_POST[$k]) ? 1 : 0;
            $pdo->prepare('INSERT INTO user_preferences (user_id,profile_public,garage_public,notify_likes,notify_comments,notify_follows) VALUES (?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE profile_public=VALUES(profile_public),garage_public=VALUES(garage_public),notify_likes=VALUES(notify_likes),notify_comments=VALUES(notify_comments),notify_follows=VALUES(notify_follows)')
                ->execute([$uid, $b('profile_public'), $b('garage_public'), $b('notify_likes'), $b('notify_comments'), $b('notify_follows')]);
            flash('Privacy and notification settings saved.');
        }
    } catch (RuntimeException $ex) { flash($ex->getMessage(), 'danger'); }
    redirect('/modules/settings/');
}
$p = $pdo->prepare('SELECT * FROM user_profiles WHERE user_id=?'); $p->execute([$uid]); $p = $p->fetch() ?: []; $pref = get_prefs($uid);
$chk = fn($k) => !empty($pref[$k]) ? 'checked' : '';
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="mb-3">Settings</h1>
<div class="row g-3">
<div class="col-lg-7"><div class="mr-card"><h3 class="h5">Profile</h3>
<form method="post" enctype="multipart/form-data" class="row g-2"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
<div class="col-md-6"><label class="form-label small">Display name</label><input name="display_name" class="form-control" value="<?= e($p['display_name'] ?? '') ?>" maxlength="60"></div>
<div class="col-md-6"><label class="form-label small">Location</label><input name="location" class="form-control" value="<?= e($p['location'] ?? '') ?>" maxlength="100"></div>
<div class="col-12"><label class="form-label small">Bio</label><textarea name="bio" rows="3" class="form-control" maxlength="500"><?= e($p['bio'] ?? '') ?></textarea></div>
<div class="col-12"><label class="form-label small">Favourite brands (comma separated)</label><input name="favorite_brands" class="form-control" value="<?= e($pref['favorite_brands'] ?? '') ?>" placeholder="Honda, Toyota, BMW" maxlength="200"></div>
<div class="col-md-6"><label class="form-label small">Profile picture</label><input type="file" name="avatar" class="form-control" accept="image/jpeg,image/png,image/webp"></div>
<div class="col-md-6"><label class="form-label small">Cover photo</label><input type="file" name="cover" class="form-control" accept="image/jpeg,image/png,image/webp"></div>
<div class="col-12"><button class="btn btn-red">Save profile</button></div></form></div></div>
<div class="col-lg-5">
<div class="mr-card mb-3"><h3 class="h5">Account</h3><div class="small text-muted mb-2">Username: <b class="text-white"><?= e($user['username']) ?></b> · Email: <b class="text-white"><?= e($user['email']) ?></b></div>
<form method="post" class="row g-2"><?= csrf_field() ?><input type="hidden" name="action" value="password"><div class="col-12"><label class="form-label small">Current password</label><input type="password" name="current" class="form-control" required></div>
<div class="col-12"><label class="form-label small">New password</label><input type="password" name="new" class="form-control" minlength="8" required></div>
<div class="col-12"><label class="form-label small">Repeat new password</label><input type="password" name="new2" class="form-control" required></div>
<div class="col-12"><button class="btn btn-outline-light">Change password</button></div></form></div>
<div class="mr-card"><h3 class="h5">Privacy &amp; notifications</h3>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="prefs">
<?php foreach (['profile_public' => 'Public profile', 'garage_public' => 'Show my garage on my profile', 'notify_likes' => 'Notify me about likes', 'notify_comments' => 'Notify me about comments', 'notify_follows' => 'Notify me about new followers'] as $k => $l): ?>
<div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="<?= $k ?>" id="<?= $k ?>" <?= $chk($k) ?>><label class="form-check-label" for="<?= $k ?>"><?= $l ?></label></div><?php endforeach; ?>
<button class="btn btn-red mt-2">Save</button></form></div></div></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
