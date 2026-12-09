<?php
$pageTitle = 'My Profile'; $active = 'profile';
require_once __DIR__ . '/../../includes/auth.php';
require_login(); $user = current_user(); $pdo = db();
$name = trim($_GET['u'] ?? $user['username']);
$s = $pdo->prepare('SELECT u.id,u.username,u.created_at,p.display_name,p.bio,p.location,p.avatar_path,p.cover_path FROM users u LEFT JOIN user_profiles p ON p.user_id=u.id WHERE u.username=?');
$s->execute([$name]); $pu = $s->fetch();
if (!$pu) { http_response_code(404); require __DIR__ . '/../../includes/header.php'; echo '<div class="mr-card empty">User not found.</div>'; require __DIR__ . '/../../includes/footer.php'; exit; }
$own = (int)$pu['id'] === (int)$user['id']; $pref = get_prefs((int)$pu['id']);
$cnt = fn($sql) => (function() use ($pdo, $sql, $pu) { $q = $pdo->prepare($sql); $q->execute([$pu['id']]); return (int)$q->fetchColumn(); })();
$followers = $cnt('SELECT COUNT(*) FROM user_followers WHERE followed_id=?'); $following = $cnt('SELECT COUNT(*) FROM user_followers WHERE follower_id=?');
$f = $pdo->prepare('SELECT 1 FROM user_followers WHERE follower_id=? AND followed_id=?'); $f->execute([$user['id'], $pu['id']]); $isFollowing = (bool)$f->fetch();
$visible = $own || $pref['profile_public']; $showGarage = $own || ($pref['profile_public'] && $pref['garage_public']);
$tab = $_GET['tab'] ?? 'garage';
if ($visible) {
    $g = $pdo->prepare('SELECT v.*, (SELECT path FROM vehicle_images i WHERE i.vehicle_id=v.id ORDER BY i.id LIMIT 1) img FROM vehicles v WHERE v.user_id=? ORDER BY is_primary DESC, id DESC'); $g->execute([$pu['id']]); $garage = $g->fetchAll();
    $m = $pdo->prepare('SELECT c.id,c.name,c.thumb_path,v.make,v.model FROM customization_projects c JOIN vehicles v ON v.id=c.vehicle_id WHERE c.user_id=? ORDER BY c.id DESC'); $m->execute([$pu['id']]); $mods = $m->fetchAll();
    $posts = fetch_posts('p.user_id=?', [$pu['id']], (int)$user['id']);
    $saved = $own ? fetch_posts('p.id IN (SELECT post_id FROM post_saves WHERE user_id=?)', [$user['id']], (int)$user['id']) : [];
}
$footExtra = '<script src="' . BASE_URL . '/assets/js/community.js"></script>';
require __DIR__ . '/../../includes/header.php';
$tabs = ['garage' => 'Garage', 'mods' => 'Modifications', 'posts' => 'Posts'] + ($own ? ['saved' => 'Saved'] : []);
?>
<div class="mr-card p-0 overflow-hidden mb-3">
  <div style="height:180px;background:<?= $pu['cover_path'] ? 'url(' . url_of($pu['cover_path']) . ') center/cover' : 'linear-gradient(120deg,#101010,#3a0000 70%,#E10600)' ?>"></div>
  <div class="p-3 d-flex flex-wrap gap-3 align-items-end" style="margin-top:-48px">
    <div style="border:4px solid var(--card);border-radius:50%;line-height:0"><?= avatar($pu['username'], $pu['avatar_path'], 96) ?></div>
    <div class="me-auto"><h2 class="mb-0"><?= e($pu['display_name'] ?: $pu['username']) ?></h2><div class="text-muted">@<?= e($pu['username']) ?><?= $pu['location'] ? ' · <i class="bi bi-geo-alt"></i> ' . e($pu['location']) : '' ?></div></div>
    <?php if ($own): ?><a class="btn btn-outline-light btn-sm" href="<?= BASE_URL ?>/modules/settings/">Edit profile</a>
    <?php else: ?><button class="btn btn-sm <?= $isFollowing ? 'btn-outline-light' : 'btn-red' ?>" data-act="follow" data-user="<?= (int)$pu['id'] ?>"><?= $isFollowing ? 'Following' : 'Follow' ?></button><?php endif; ?>
  </div>
  <?php if ($visible): ?><div class="px-3 pb-3">
    <?php if ($pu['bio']): ?><p class="mb-2"><?= nl2br(e($pu['bio'])) ?></p><?php endif; ?>
    <?php if ($pref['favorite_brands']): ?><div class="mb-2"><?php foreach (array_filter(array_map('trim', explode(',', $pref['favorite_brands']))) as $b): ?><span class="badge badge-src me-1"><?= e($b) ?></span><?php endforeach; ?></div><?php endif; ?>
    <div class="d-flex gap-4"><div><span class="mr-num" style="font-size:1.5rem"><?= $followers ?></span> <span class="text-muted small">Followers</span></div><div><span class="mr-num" style="font-size:1.5rem"><?= $following ?></span> <span class="text-muted small">Following</span></div><div><span class="mr-num" style="font-size:1.5rem"><?= count($posts) ?></span> <span class="text-muted small">Posts</span></div></div></div><?php endif; ?>
</div>
<?php if (!$visible): ?><div class="mr-card empty"><i class="bi bi-lock fs-1"></i><p class="mt-2 mb-0">This profile is private.</p></div>
<?php else: ?>
<ul class="nav nav-pills mb-3"><?php foreach ($tabs as $k => $l): ?><li class="nav-item"><a class="nav-link <?= $tab === $k ? 'active bg-danger' : '' ?>" href="?u=<?= urlencode($pu['username']) ?>&tab=<?= $k ?>"><?= $l ?></a></li><?php endforeach; ?></ul>
<?php if ($tab === 'garage'): ?>
  <?php if (!$showGarage): ?><div class="mr-card empty">This garage is private.</div><?php elseif (!$garage): ?><div class="mr-card empty">No vehicles yet.</div><?php endif; ?>
  <div class="row g-3"><?php if ($showGarage) foreach ($garage as $v): ?><div class="col-md-6 col-xl-4"><div class="mr-card h-100">
    <?php if ($v['img']): ?><img class="vehicle-thumb mb-2" src="<?= url_of($v['img']) ?>" alt=""><?php endif; ?><h3 class="h5 mb-0"><?= e(vehicle_label($v)) ?></h3><div class="small text-muted"><?= e(implode(' · ', array_filter([$v['nickname'], $v['body_type'], $v['color']]))) ?></div></div></div><?php endforeach; ?></div>
<?php elseif ($tab === 'mods'): ?>
  <?php if (!$mods): ?><div class="mr-card empty">No saved modification projects.</div><?php endif; ?>
  <div class="row g-3"><?php foreach ($mods as $m): ?><div class="col-6 col-md-4 col-xl-3"><div class="mr-card p-2"><?php if ($m['thumb_path']): ?><img class="vehicle-thumb mb-2" src="<?= url_of($m['thumb_path']) ?>" alt=""><?php endif; ?>
    <div class="small fw-semibold"><?= e($m['name']) ?></div><div class="small text-muted"><?= e($m['make'] . ' ' . $m['model']) ?></div>
    <?php if ($own): ?><a class="btn btn-sm btn-outline-light mt-2" href="<?= BASE_URL ?>/modules/customizer/?project=<?= (int)$m['id'] ?>">Open in Customizer</a><?php endif; ?></div></div><?php endforeach; ?></div>
<?php elseif ($tab === 'saved' && $own): ?>
  <?php if (!$saved): ?><div class="mr-card empty">No saved posts yet.</div><?php endif; foreach ($saved as $p) include __DIR__ . '/../../includes/post_card.php'; ?>
<?php else: ?>
  <?php if (!$posts): ?><div class="mr-card empty">No posts yet.</div><?php endif; foreach ($posts as $p) include __DIR__ . '/../../includes/post_card.php'; ?>
<?php endif; endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
