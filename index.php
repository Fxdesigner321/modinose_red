<?php
$pageTitle = 'Dashboard'; $active = 'dashboard';
require __DIR__ . '/includes/header.php';
$pdo = db();
$q = $pdo->prepare('SELECT v.*, (SELECT path FROM vehicle_images i WHERE i.vehicle_id=v.id ORDER BY i.id LIMIT 1) AS img
                    FROM vehicles v WHERE v.user_id=? ORDER BY v.is_primary DESC, v.id DESC');
$q->execute([$user['id']]);
$vehicles = $q->fetchAll();
$main = $vehicles[0] ?? null;
$maint = $pdo->prepare('SELECT m.item, m.performed_on, v.make, v.model FROM maintenance_records m JOIN vehicles v ON v.id=m.vehicle_id WHERE v.user_id=? ORDER BY m.performed_on DESC LIMIT 4');
$maint->execute([$user['id']]);
$maint = $maint->fetchAll();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div><h1 class="mb-0">Welcome back, <?= e($user['display_name'] ?: $user['username']) ?></h1>
  <div class="text-muted">Your garage at a glance.</div></div>
  <a href="<?= BASE_URL ?>/modules/garage/?add=1" class="btn btn-red"><i class="bi bi-plus-lg me-1"></i> Add vehicle</a>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <?php if ($main): ?>
    <div class="vehicle-hero">
      <?php if ($main['img']): ?><img src="<?= BASE_URL . '/' . e($main['img']) ?>" alt=""><?php endif; ?>
      <div class="overlay">
        <span class="badge badge-src mb-2">PRIMARY VEHICLE</span>
        <h2 class="mb-1"><?= e(trim(($main['year'] ?: '') . ' ' . $main['make'] . ' ' . $main['model'])) ?></h2>
        <div class="text-muted"><?= e(implode(' · ', array_filter([$main['generation'], $main['body_type'], $main['color'], $main['engine']]))) ?></div>
        <div class="mt-2"><span class="badge badge-src"><?= $main['identified_by'] === 'ai' ? 'AI-identified · ' . e($main['ai_confidence']) . '% confidence' : 'Entered manually' ?></span></div>
      </div>
    </div>
    <?php else: ?>
    <div class="mr-card empty"><i class="bi bi-car-front fs-1"></i><p class="mt-2 mb-3">No vehicles yet. Add your first car to unlock the dashboard.</p>
    <a href="<?= BASE_URL ?>/modules/garage/?add=1" class="btn btn-red">Add your first vehicle</a></div>
    <?php endif; ?>
  </div>
  <div class="col-lg-4">
    <div class="row g-3">
      <div class="col-6 col-lg-12"><div class="mr-card"><div class="text-muted small">Vehicles in garage</div><div class="mr-num"><?= count($vehicles) ?></div></div></div>
      <div class="col-6 col-lg-12"><div class="mr-card"><div class="text-muted small">Vehicle health</div>
        <div class="fw-semibold mt-1">No data</div><div class="small text-muted">Health status needs real OBD2 readings. Connect an adapter in <a class="text-white" href="<?= BASE_URL ?>/modules/diagnostics/">Diagnostics</a>; nothing is simulated here.</div></div></div>
    </div>
  </div>

  <div class="col-md-6"><div class="mr-card h-100"><h3 class="h5">Recent maintenance</h3>
    <?php if ($maint): foreach ($maint as $m): ?>
      <div class="d-flex justify-content-between border-top border-secondary-subtle py-2"><span><?= e($m['item']) ?> <span class="text-muted">· <?= e($m['make'] . ' ' . $m['model']) ?></span></span><span class="text-muted"><?= e($m['performed_on']) ?></span></div>
    <?php endforeach; else: ?><div class="empty">No maintenance records yet.</div><?php endif; ?>
  </div></div>
  <div class="col-md-6"><div class="mr-card h-100"><h3 class="h5">Quick actions</h3>
    <div class="d-grid gap-2">
      <a class="btn btn-outline-light text-start" href="<?= BASE_URL ?>/modules/garage/"><i class="bi bi-car-front me-2"></i>Manage My Garage</a>
      <a class="btn btn-outline-light text-start" href="<?= BASE_URL ?>/modules/customizer/"><i class="bi bi-palette me-2"></i>Open Car Customizer</a>
      <a class="btn btn-outline-light text-start" href="<?= BASE_URL ?>/modules/scanner/"><i class="bi bi-camera me-2"></i>Scan a car with AI</a>
      <a class="btn btn-outline-light text-start" href="<?= BASE_URL ?>/modules/diagnostics/"><i class="bi bi-activity me-2"></i>Run diagnostics</a>
      <a class="btn btn-outline-light text-start" href="<?= BASE_URL ?>/modules/community/"><i class="bi bi-people me-2"></i>Open Community</a>
    </div></div></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
