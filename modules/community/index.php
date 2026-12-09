<?php
$pageTitle = 'Community'; $active = 'community';
require_once __DIR__ . '/../../includes/auth.php';
require_login(); $user = current_user(); $pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $body = trim($_POST['body'] ?? ''); $cat = $_POST['category'] ?? '';
        if ($body === '' || mb_strlen($body) > 5000) throw new RuntimeException('Write something (max 5000 characters).');
        if (!in_array($cat, COMMUNITY_CATEGORIES, true)) throw new RuntimeException('Choose a category.');
        $paths = [];
        for ($i = 0; $i < 4; $i++) if (!empty($_FILES['images']['name'][$i])) {
            $f = ['name' => $_FILES['images']['name'][$i], 'tmp_name' => $_FILES['images']['tmp_name'][$i], 'size' => $_FILES['images']['size'][$i], 'error' => $_FILES['images']['error'][$i]];
            if ($p = save_image($f, 'community')) $paths[] = $p;
        }
        $pdo->prepare('INSERT INTO community_posts (user_id,category,vehicle_info,body) VALUES (?,?,?,?)')->execute([$user['id'], $cat, mb_substr(trim($_POST['vehicle_info'] ?? ''), 0, 120) ?: null, $body]);
        $pid = (int)$pdo->lastInsertId();
        foreach ($paths as $p) $pdo->prepare('INSERT INTO post_images (post_id,path) VALUES (?,?)')->execute([$pid, $p]);
        flash('Post published.');
    } catch (RuntimeException $ex) { flash($ex->getMessage(), 'danger'); }
    redirect('/modules/community/');
}

$cat = $_GET['cat'] ?? ''; $tab = $_GET['tab'] ?? 'all'; $q = trim($_GET['q'] ?? '');
$where = '1=1'; $params = [];
if (isset($_GET['post'])) { $where = 'p.id=?'; $params = [(int)$_GET['post']]; }
else {
    if (in_array($cat, COMMUNITY_CATEGORIES, true)) { $where .= ' AND p.category=?'; $params[] = $cat; }
    if ($tab === 'following') { $where .= ' AND p.user_id IN (SELECT followed_id FROM user_followers WHERE follower_id=?)'; $params[] = $user['id']; }
    if ($tab === 'saved') { $where .= ' AND p.id IN (SELECT post_id FROM post_saves WHERE user_id=?)'; $params[] = $user['id']; }
    if ($q !== '') { $where .= ' AND (p.body LIKE ? OR p.vehicle_info LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
}
$posts = fetch_posts($where, $params, (int)$user['id']);
$footExtra = '<script src="' . BASE_URL . '/assets/js/community.js"></script>';
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="mb-3">Community</h1>
<div class="row g-3">
<div class="col-lg-3"><div class="mr-card">
  <form method="get" class="mb-3"><input name="q" class="form-control form-control-sm" placeholder="Search posts…" value="<?= e($q) ?>"></form>
  <div class="list-group list-group-flush">
    <a class="list-group-item bg-transparent text-white <?= !$cat && $tab === 'all' ? 'fw-bold' : '' ?>" href="?">All posts</a>
    <a class="list-group-item bg-transparent text-white <?= $tab === 'following' ? 'fw-bold' : '' ?>" href="?tab=following">Following</a>
    <a class="list-group-item bg-transparent text-white <?= $tab === 'saved' ? 'fw-bold' : '' ?>" href="?tab=saved">Saved</a>
    <div class="text-muted small mt-2 mb-1">Categories</div>
    <?php foreach (COMMUNITY_CATEGORIES as $c): ?><a class="list-group-item bg-transparent text-white border-0 py-1 <?= $cat === $c ? 'fw-bold text-danger' : '' ?>" href="?cat=<?= urlencode($c) ?>"><?= e($c) ?></a><?php endforeach; ?>
  </div></div></div>
<div class="col-lg-9">
  <div class="mr-card mb-3"><form method="post" enctype="multipart/form-data" class="row g-2"><?= csrf_field() ?>
    <div class="col-12"><textarea name="body" class="form-control" rows="2" placeholder="Share a build, ask a question, suggest a mod…" required maxlength="5000"></textarea></div>
    <div class="col-md-4"><select name="category" class="form-select"><?php foreach (COMMUNITY_CATEGORIES as $c): ?><option <?= $c === $cat ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><input name="vehicle_info" class="form-control" placeholder="Vehicle (e.g. 2018 Civic Type R)" maxlength="120"></div>
    <div class="col-md-4"><input type="file" name="images[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple></div>
    <div class="col-12 text-end"><button class="btn btn-red"><i class="bi bi-send me-1"></i> Post</button></div></form></div>
  <?php if (!$posts): ?><div class="mr-card empty">No posts here yet. Be the first to post.</div><?php endif; ?>
  <?php foreach ($posts as $p) include __DIR__ . '/../../includes/post_card.php'; ?>
</div></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
