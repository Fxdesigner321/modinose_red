<?php
$pageTitle = 'Diagnostics'; $active = 'diagnostics';
require_once __DIR__ . '/../../includes/auth.php';
require_login(); $user = current_user(); $pdo = db();
$vehicles = user_vehicles($user['id']);
$dtc = []; foreach ($pdo->query('SELECT code,description,severity,advice FROM diagnostic_codes') as $r) $dtc[$r['code']] = $r;
$h = $pdo->prepare('SELECT r.id,r.source,r.created_at,r.dtcs,v.make,v.model FROM diagnostic_reports r LEFT JOIN vehicles v ON v.id=r.vehicle_id WHERE r.user_id=? ORDER BY r.id DESC LIMIT 15');
$h->execute([$user['id']]); $hist = $h->fetchAll();
$headExtra = '<style>.gauge-card{text-align:center}.gauge-card canvas{max-width:100%}.tile .v{font-family:"Barlow Condensed",sans-serif;font-style:italic;font-weight:800;font-size:1.8rem}
#modeBanner{font-weight:700}</style>';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2"><h1 class="mb-0">Diagnostics</h1>
  <select id="vehicleSel" class="form-select w-auto"><option value="">No vehicle selected</option><?php foreach ($vehicles as $v): ?><option value="<?= (int)$v['id'] ?>"><?= e(vehicle_label($v)) ?></option><?php endforeach; ?></select></div>

<div class="mr-card mb-3">
  <div id="modeBanner" class="alert alert-secondary py-2 mb-3"><i class="bi bi-plug me-1"></i><span id="modeText">Not connected. No data is shown until you connect a real OBD2 adapter or start Demo mode.</span></div>
  <div class="d-flex flex-wrap gap-2 align-items-center">
    <select id="baud" class="form-select form-select-sm w-auto" title="Serial speed"><option value="38400">USB/Serial 38400</option><option value="115200">USB/Serial 115200</option><option value="9600">USB/Serial 9600</option></select>
    <button class="btn btn-red btn-sm" id="btnSerial"><i class="bi bi-usb-symbol me-1"></i> Connect USB / Serial</button>
    <button class="btn btn-red btn-sm" id="btnBle"><i class="bi bi-bluetooth me-1"></i> Connect Bluetooth (BLE)</button>
    <button class="btn btn-outline-warning btn-sm" id="btnDemo"><i class="bi bi-play-circle me-1"></i> Demo mode</button>
    <button class="btn btn-outline-light btn-sm" id="btnDisc" disabled>Disconnect</button>
  </div>
  <div class="small text-muted mt-2">Needs Chrome or Edge on <code>localhost</code> or HTTPS (Web Serial / Web Bluetooth) and an ELM327-compatible adapter. Classic-Bluetooth (non-BLE) adapters: pair in Windows first, then use “USB / Serial” on the COM port Windows creates.</div>
</div>

<div class="row g-3 mb-3">
  <div class="col-6 col-md-3"><div class="mr-card gauge-card"><canvas id="gRpm" width="200" height="130"></canvas></div></div>
  <div class="col-6 col-md-3"><div class="mr-card gauge-card"><canvas id="gSpeed" width="200" height="130"></canvas></div></div>
  <div class="col-6 col-md-3"><div class="mr-card gauge-card"><canvas id="gCool" width="200" height="130"></canvas></div></div>
  <div class="col-6 col-md-3"><div class="mr-card gauge-card"><canvas id="gThr" width="200" height="130"></canvas></div></div>
</div>
<div class="row g-3 mb-3">
  <?php foreach (['iat' => 'Intake air (°C)', 'o2' => 'O2 B1S1 (V)', 'fuel' => 'Fuel system status', 'voltage' => 'Module voltage (V)'] as $k => $l): ?>
  <div class="col-6 col-md-3"><div class="mr-card tile"><div class="text-muted small"><?= $l ?></div><div class="v" id="t_<?= $k ?>">--</div></div></div><?php endforeach; ?>
</div>
<div class="d-flex flex-wrap gap-2 mb-3">
  <button class="btn btn-outline-light btn-sm" id="btnLive" disabled><i class="bi bi-activity"></i> Start live data</button>
  <button class="btn btn-outline-light btn-sm" id="btnRead" disabled><i class="bi bi-search"></i> Read trouble codes</button>
  <button class="btn btn-outline-danger btn-sm" id="btnClear" disabled><i class="bi bi-eraser"></i> Clear codes</button>
  <button class="btn btn-red btn-sm" id="btnSave" disabled><i class="bi bi-save"></i> Save report</button>
</div>
<div class="row g-3">
  <div class="col-lg-7"><div class="mr-card"><h3 class="h5">Live graph</h3><canvas id="chart" height="120"></canvas></div></div>
  <div class="col-lg-5"><div class="mr-card"><h3 class="h5">Trouble codes</h3><div id="dtcList" class="small text-muted">Read codes to see them here.</div></div></div>
</div>
<div class="mr-card mt-3"><h3 class="h5">Diagnostic history</h3>
<?php if (!$hist): ?><div class="empty">No saved reports yet.</div><?php endif; ?>
<?php foreach ($hist as $r): ?><div class="d-flex justify-content-between align-items-center border-top border-secondary-subtle py-2 small">
  <span><?= $r['source'] === 'demo' ? '<span class="badge bg-warning text-dark">DEMO</span>' : '<span class="badge bg-success">OBD2</span>' ?> <?= e($r['created_at']) ?> · <?= $r['make'] ? e($r['make'] . ' ' . $r['model']) : 'No vehicle' ?> · <?= count(json_decode($r['dtcs'], true) ?: []) ?> code(s)</span>
  <span><a class="btn btn-sm btn-outline-light" href="report.php?id=<?= (int)$r['id'] ?>" target="_blank">Report / PDF</a>
  <button class="btn btn-sm btn-outline-danger" data-del="<?= (int)$r['id'] ?>"><i class="bi bi-trash"></i></button></span></div><?php endforeach; ?></div>
<?php
$footExtra = '<script>window.MR_DTC=' . json_encode($dtc, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="' . BASE_URL . '/assets/js/obd.js"></script>';
require __DIR__ . '/../../includes/footer.php'; ?>
