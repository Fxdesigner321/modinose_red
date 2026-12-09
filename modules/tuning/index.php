<?php
$pageTitle = 'Engine Tuning'; $active = 'tuning';
require_once __DIR__ . '/../../includes/auth.php';
require_login(); $user = current_user(); $pdo = db();
$vehicles = user_vehicles($user['id']);
$s = $pdo->prepare('SELECT t.id,t.name,t.params_json,t.created_at,v.make,v.model FROM tuning_configs t LEFT JOIN vehicles v ON v.id=t.vehicle_id WHERE t.user_id=? ORDER BY t.id DESC');
$s->execute([$user['id']]); $saved = $s->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2"><h1 class="mb-0">Engine Tuning</h1>
  <span class="badge bg-warning text-dark fs-6">SIMULATOR · not connected to any ECU</span></div>
<div class="alert alert-secondary small"><i class="bi bi-shield-exclamation me-1"></i> Everything on this page is a <strong>calculation on your own inputs</strong>, using a simple illustrative model. It is not a dyno result and <strong>does not change your engine or ECU</strong>. Real ECU changes need verified hardware, validated maps and safety checks, which this app does not do. For real engine readings use <a class="text-white" href="../diagnostics/">Diagnostics</a>.</div>

<div class="row g-3">
<div class="col-lg-4"><div class="mr-card">
  <label class="form-label small">Vehicle (optional)</label>
  <select id="vehicle" class="form-select mb-2"><option value="">None</option><?php foreach ($vehicles as $v): ?><option value="<?= (int)$v['id'] ?>"><?= e(vehicle_label($v)) ?></option><?php endforeach; ?></select>
  <div class="row g-2"><div class="col-6"><label class="form-label small">Stock power (hp)</label><input type="number" id="stockHp" class="form-control" value="150" min="20" max="2000"></div>
  <div class="col-6"><label class="form-label small">Redline (rpm)</label><input type="number" id="redline" class="form-control" value="6500" min="3000" max="14000"></div></div>
  <div class="small text-muted mb-3">Enter your car's manufacturer-rated figures.</div>
  <div class="btn-group w-100 mb-3" id="profiles"><button class="btn btn-outline-light active" data-p="daily">Daily</button><button class="btn btn-outline-light" data-p="sport">Sport</button><button class="btn btn-outline-light" data-p="performance">Perf.</button><button class="btn btn-outline-light" data-p="track">Track</button></div>
  <label class="form-label small">Ignition timing offset: <b id="timingV"></b>°</label><input type="range" id="timing" min="-5" max="8" step=".5" class="form-range">
  <label class="form-label small">Target air-fuel ratio: <b id="afrV"></b></label><input type="range" id="afr" min="10.5" max="15.5" step=".1" class="form-range">
  <label class="form-label small">Throttle response: <b id="throttleV"></b>%</label><input type="range" id="throttle" min="-20" max="60" step="5" class="form-range">
  <label class="form-label small">Rev limit change: <b id="revlimitV"></b> rpm</label><input type="range" id="revlimit" min="-500" max="1000" step="100" class="form-range">
  <div id="warn" class="small"></div>
  <hr><div class="input-group"><input id="cfgName" class="form-control" placeholder="Name this setup"><button class="btn btn-red" id="saveCfg">Save</button></div>
</div></div>

<div class="col-lg-8">
  <div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="mr-card"><div class="text-muted small">Est. peak power</div><div class="mr-num" id="kHp">--</div><div class="small text-muted" id="kHpD"></div></div></div>
    <div class="col-6 col-md-3"><div class="mr-card"><div class="text-muted small">Est. peak torque</div><div class="mr-num" id="kTq">--</div><div class="small text-muted">Nm</div></div></div>
    <div class="col-6 col-md-3"><div class="mr-card"><div class="text-muted small">Rev limit</div><div class="mr-num" id="kRev">--</div><div class="small text-muted">rpm</div></div></div>
    <div class="col-6 col-md-3"><div class="mr-card"><div class="text-muted small">Air-fuel / timing</div><div class="mr-num" style="font-size:1.6rem" id="kAfr">--</div><div class="small text-muted" id="kTim"></div></div></div>
  </div>
  <div class="mr-card mb-3"><h3 class="h5">Estimated power &amp; torque curve</h3><canvas id="curve" height="110"></canvas></div>
  <div class="mr-card"><h3 class="h5">Compare profiles</h3><canvas id="compare" height="90"></canvas></div>
</div></div>

<div class="mr-card mt-3"><h3 class="h5">Saved setups</h3>
<?php if (!$saved): ?><div class="empty">Nothing saved yet.</div><?php endif; ?>
<?php foreach ($saved as $t): $p = json_decode($t['params_json'], true); ?>
<div class="d-flex justify-content-between align-items-center border-top border-secondary-subtle py-2 small">
  <span><strong><?= e($t['name']) ?></strong> · <?= e(ucfirst($p['profile'])) ?> · <?= $t['make'] ? e($t['make'] . ' ' . $t['model']) : 'no vehicle' ?> <span class="text-muted"><?= e($t['created_at']) ?></span></span>
  <span><button class="btn btn-sm btn-outline-light" data-load='<?= e($t['params_json']) ?>'>Load</button> <button class="btn btn-sm btn-outline-danger" data-del="<?= (int)$t['id'] ?>"><i class="bi bi-trash"></i></button></span></div>
<?php endforeach; ?></div>
<?php
$footExtra = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><script src="' . BASE_URL . '/assets/js/tuning.js"></script>';
require __DIR__ . '/../../includes/footer.php'; ?>
