<?php
$pageTitle = 'AI Car Scanner'; $active = 'scanner';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/ai.php';
require_login();
$user = current_user(); $pdo = db();
$tab = ($_GET['tab'] ?? 'identify') === 'inspect' ? 'inspect' : 'identify';
$result = null; $scanId = 0; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    try {
        if ($act === 'analyze') {
            $kind = ($_POST['kind'] ?? '') === 'inspect' ? 'inspect' : 'identify'; $tab = $kind;
            if (!ai_online()) throw new RuntimeException('The AI service is not running. See the setup steps below.');
            $imgs = [];
            foreach (['front','rear','side','interior','extra'] as $a) {
                if (!empty($_FILES[$a]['name'])) { $p = save_image($_FILES[$a], 'vehicles'); if ($p) $imgs[] = ['path' => $p, 'angle' => $a]; }
            }
            if (!$imgs) throw new RuntimeException('Upload at least one photo.');
            $result = ai_call($kind === 'inspect' ? '/inspect' : '/identify', $imgs);
            $pdo->prepare('INSERT INTO scan_reports (user_id,kind,image_paths,result_json) VALUES (?,?,?,?)')
                ->execute([$user['id'], $kind, json_encode($imgs), json_encode($result)]);
            $scanId = (int)$pdo->lastInsertId();
        } elseif ($act === 'save_identified') {
            $s = $pdo->prepare("SELECT * FROM scan_reports WHERE id=? AND user_id=? AND kind='identify'");
            $s->execute([(int)$_POST['scan_id'], $user['id']]); $scan = $s->fetch();
            if (!$scan) throw new RuntimeException('Scan not found.');
            $make = trim($_POST['make'] ?? ''); $model = trim($_POST['model'] ?? '');
            if ($make === '' || $model === '') throw new RuntimeException('Make and model are required (correct them if the AI was unsure).');
            $conf = json_decode($scan['result_json'], true)['confidence']['model'] ?? null;
            $corrected = $make !== (json_decode($scan['result_json'], true)['make'] ?? '') || $model !== (json_decode($scan['result_json'], true)['model'] ?? '');
            $first = !$pdo->query('SELECT 1 FROM vehicles WHERE user_id=' . (int)$user['id'])->fetch();
            $year = preg_match('/\d{4}/', $_POST['year'] ?? '', $m) ? (int)$m[0] : null;
            $pdo->prepare('INSERT INTO vehicles (user_id,make,model,generation,year,body_type,color,identified_by,ai_confidence,notes,is_primary) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$user['id'], mb_substr($make,0,60), mb_substr($model,0,60), mb_substr(trim($_POST['generation'] ?? ''),0,60) ?: null, $year,
                    mb_substr(trim($_POST['body_type'] ?? ''),0,40) ?: null, mb_substr(trim($_POST['color'] ?? ''),0,40) ?: null,
                    $corrected ? 'manual' : 'ai', $corrected || $conf === null ? null : (float)$conf, mb_substr(trim($_POST['notes'] ?? ''),0,2000) ?: null, $first ? 1 : 0]);
            $vid = (int)$pdo->lastInsertId();
            foreach (json_decode($scan['image_paths'], true) as $im)
                $pdo->prepare('INSERT INTO vehicle_images (vehicle_id,path,view_angle) VALUES (?,?,?)')->execute([$vid, $im['path'], in_array($im['angle'], ['front','rear','side','interior']) ? $im['angle'] : 'other']);
            flash('Vehicle saved to My Garage. Confirm the engine details yourself, as photos cannot show them.');
            redirect('/modules/garage/');
        }
    } catch (RuntimeException $ex) { $err = $ex->getMessage(); }
}
$online = ai_online();
$hist = $pdo->prepare('SELECT id,kind,created_at FROM scan_reports WHERE user_id=? ORDER BY id DESC LIMIT 5');
$hist->execute([$user['id']]); $hist = $hist->fetchAll();
$val = fn($k) => e($result[$k] ?? '');
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="mb-0">AI Car Scanner</h1>
  <span class="badge <?= $online ? 'bg-success' : 'bg-secondary' ?>"><?= $online ? 'AI service online' : 'AI service offline' ?></span></div>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<ul class="nav nav-pills mb-3"><li class="nav-item"><a class="nav-link <?= $tab === 'identify' ? 'active bg-danger' : '' ?>" href="?tab=identify">Identify a car</a></li>
<li class="nav-item"><a class="nav-link <?= $tab === 'inspect' ? 'active bg-danger' : '' ?>" href="?tab=inspect">Inspect condition</a></li></ul>

<div class="row g-3"><div class="col-lg-5"><div class="mr-card">
<h3 class="h5"><?= $tab === 'inspect' ? 'Upload photos to inspect' : 'Upload photos to identify' ?></h3>
<p class="text-muted small"><?= $tab === 'inspect'
  ? 'Checks only what is visible: scratches, dents, rust, paint, tyres, engine-bay parts, warning lights. It cannot find hidden mechanical problems.'
  : 'Identifies make, model and generation from the exterior. Engine and trim are not detectable from photos, so you confirm those yourself.' ?></p>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="analyze"><input type="hidden" name="kind" value="<?= $tab ?>">
<?php foreach (['front' => 'Front', 'rear' => 'Rear', 'side' => 'Side', 'interior' => 'Interior / dashboard', 'extra' => 'Extra (engine bay, tyre…)'] as $k => $lbl): ?>
<div class="mb-2"><label class="form-label small mb-1"><?= $lbl ?></label><input type="file" class="form-control form-control-sm" name="<?= $k ?>" accept="image/jpeg,image/png,image/webp"></div>
<?php endforeach; ?>
<button class="btn btn-red w-100 mt-2" <?= $online ? '' : 'disabled' ?>><i class="bi bi-cpu me-1"></i> Analyse</button></form>
<?php if (!$online): ?><div class="alert alert-warning small mt-3 mb-0"><strong>Start the AI service:</strong><ol class="mb-0 ps-3">
<li>Install Python 3.10+ from python.org (tick “Add to PATH”).</li><li>Open a terminal in <code>modinose-red/ai-service</code>.</li>
<li><code>pip install -r requirements.txt</code></li><li><code>set ANTHROPIC_API_KEY=your_key</code> (cmd) then <code>uvicorn main:app --port 8000</code></li><li>Refresh this page.</li></ol></div><?php endif; ?>
</div>
<?php if ($hist): ?><div class="mr-card mt-3"><h3 class="h6">Recent scans</h3><?php foreach ($hist as $h): ?><div class="small text-muted"><?= e($h['kind']) ?> · <?= e($h['created_at']) ?></div><?php endforeach; ?></div><?php endif; ?>
</div>

<div class="col-lg-7">
<?php if ($result && $tab === 'identify'): $c = $result['confidence'] ?? []; ?>
<div class="mr-card"><h3 class="h5">AI result <span class="small text-muted">(editable, correct anything that's wrong)</span></h3>
<div class="mb-3"><?php foreach (['make','model','generation','year'] as $k): $v = (int)($c[$k] ?? 0); ?>
  <div class="small d-flex justify-content-between"><span><?= ucfirst($k) ?> confidence</span><span><?= $v ?>%</span></div>
  <div class="progress mb-2" style="height:6px"><div class="progress-bar <?= $v >= 75 ? 'bg-success' : ($v >= 45 ? 'bg-warning' : 'bg-danger') ?>" style="width:<?= $v ?>%"></div></div><?php endforeach; ?></div>
<?php if (!empty($result['visible_modifications'])): ?><div class="mb-3 small"><strong>Visible modifications:</strong> <?= e(implode(', ', $result['visible_modifications'])) ?></div><?php endif; ?>
<?php if (!empty($result['notes'])): ?><div class="small text-muted mb-3"><?= e($result['notes']) ?></div><?php endif; ?>
<form method="post" class="row g-2"><?= csrf_field() ?><input type="hidden" name="action" value="save_identified"><input type="hidden" name="scan_id" value="<?= $scanId ?>">
<div class="col-md-6"><label class="form-label small">Make</label><input name="make" class="form-control" value="<?= $val('make') ?>"></div>
<div class="col-md-6"><label class="form-label small">Model</label><input name="model" class="form-control" value="<?= $val('model') ?>"></div>
<div class="col-md-6"><label class="form-label small">Generation</label><input name="generation" class="form-control" value="<?= $val('generation') ?>"></div>
<div class="col-md-6"><label class="form-label small">Year (estimate)</label><input name="year" class="form-control" value="<?= $val('year_estimate') ?>"></div>
<div class="col-md-6"><label class="form-label small">Body type</label><input name="body_type" class="form-control" value="<?= $val('body_type') ?>"></div>
<div class="col-md-6"><label class="form-label small">Colour</label><input name="color" class="form-control" value="<?= $val('color') ?>"></div>
<div class="col-12"><button class="btn btn-red"><i class="bi bi-save me-1"></i> Save to My Garage</button></div></form></div>
<?php elseif ($result && $tab === 'inspect'): ?>
<div class="mr-card"><h3 class="h5">Inspection findings</h3>
<?php if (!empty($result['summary'])): ?><p class="small text-muted"><?= e($result['summary']) ?></p><?php endif; ?>
<?php if (empty($result['findings'])): ?><div class="empty">No visible issues detected in these photos.</div><?php endif; ?>
<?php foreach ($result['findings'] ?? [] as $f): $sev = $f['severity'] ?? 'low'; ?>
<div class="border-top border-secondary-subtle py-3"><div class="d-flex justify-content-between"><strong><?= e($f['issue'] ?? '') ?></strong>
<span class="badge <?= ['high'=>'bg-danger','medium'=>'bg-warning text-dark'][$sev] ?? 'bg-secondary' ?>"><?= e($sev) ?> (estimate)</span></div>
<div class="small"><?= e($f['description'] ?? '') ?> <?= !empty($f['location']) ? '· ' . e($f['location']) : '' ?></div>
<div class="small text-muted mt-1"><i class="bi bi-search me-1"></i><?= e($f['recommended_inspection'] ?? '') ?></div>
<div class="small text-muted"><i class="bi bi-wrench me-1"></i><?= e($f['suggested_repair'] ?? '') ?></div></div>
<?php endforeach; ?>
<div class="alert alert-secondary small mt-2 mb-0">Photos can only show visible condition. A professional inspection is needed for hidden mechanical problems.</div></div>
<?php else: ?><div class="mr-card empty"><i class="bi bi-camera fs-1"></i><p class="mt-2 mb-0">Results will appear here after you analyse your photos.</p></div><?php endif; ?>
</div></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
