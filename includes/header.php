<?php
require_once __DIR__ . '/auth.php';
require_login();
$user = current_user();
$flash = flash();
$ns = db()->prepare('SELECT id,message,is_read,created_at FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 8');
$ns->execute([$user['id']]); $notes = $ns->fetchAll();
$unread = count(array_filter($notes, fn($n) => !$n['is_read']));
?><!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= csrf_token() ?>">
<title><?= e($pageTitle ?? 'Dashboard') ?> · <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600&family=Barlow+Condensed:ital,wght@1,700;1,800&display=swap" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/modinose.css" rel="stylesheet">
<?= $headExtra ?? '' ?>
</head>
<body>
<?php include __DIR__ . '/sidebar.php'; ?>
<div class="mr-main">
  <header class="mr-topbar">
    <button class="btn btn-icon" id="sidebarToggle" aria-label="Toggle sidebar"><i class="bi bi-list"></i></button>
    <form class="mr-search" role="search" onsubmit="return false"><i class="bi bi-search"></i><input type="search" class="form-control" placeholder="Search vehicles…" id="globalSearch"></form>
    <div class="ms-auto d-flex align-items-center gap-2">
      <a class="btn btn-outline-light btn-sm d-none d-sm-inline-flex" href="<?= BASE_URL ?>/modules/garage/"><i class="bi bi-car-front me-1"></i> My Garage</a>
      <div class="dropdown">
        <button class="btn btn-icon position-relative" data-bs-toggle="dropdown" id="bellBtn" title="Notifications"><i class="bi bi-bell"></i>
          <?php if ($unread): ?><span class="badge bg-danger position-absolute top-0 end-0 rounded-pill" id="bellCount" style="font-size:.6rem"><?= $unread ?></span><?php endif; ?></button>
        <div class="dropdown-menu dropdown-menu-end p-2" style="min-width:290px">
          <?php if (!$notes): ?><div class="text-muted small p-2">No notifications yet.</div><?php endif; ?>
          <?php foreach ($notes as $n): ?><div class="small p-2 border-bottom border-secondary-subtle <?= $n['is_read'] ? 'text-muted' : '' ?>"><?= e($n['message']) ?><div class="text-muted" style="font-size:.7rem"><?= e($n['created_at']) ?></div></div><?php endforeach; ?>
        </div>
      </div>
      <a href="<?= BASE_URL ?>/modules/profile/"><?= avatar($user['username'], $user['avatar_path'] ?? null) ?></a>
    </div>
  </header>
  <main class="mr-content">
  <?php if ($flash): ?><div class="alert alert-<?= e($flash[1]) ?> alert-dismissible fade show"><?= e($flash[0]) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
