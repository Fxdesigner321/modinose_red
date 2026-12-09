<?php
$pageTitle = 'Car Customizer'; $active = 'customizer';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
$user = current_user(); $pdo = db();
$vehicles = user_vehicles($user['id']);
$project = null; $state = null;
if (isset($_GET['project'])) {
    $s = $pdo->prepare('SELECT * FROM customization_projects WHERE id=? AND user_id=?');
    $s->execute([(int)$_GET['project'], $user['id']]); $project = $s->fetch() ?: null;
    if ($project) { $state = json_decode($project['state_json'], true); $_GET['vehicle'] = $project['vehicle_id']; $_GET['img'] = $state['image_id'] ?? 0; }
}
$vid = (int)($_GET['vehicle'] ?? ($vehicles[0]['id'] ?? 0));
$images = []; $projects = []; $current = null;
if ($vid) {
    $s = $pdo->prepare('SELECT i.id,i.path,i.view_angle FROM vehicle_images i JOIN vehicles v ON v.id=i.vehicle_id WHERE v.id=? AND v.user_id=? ORDER BY i.id');
    $s->execute([$vid, $user['id']]); $images = $s->fetchAll();
    $p = $pdo->prepare('SELECT id,name,thumb_path,created_at FROM customization_projects WHERE vehicle_id=? AND user_id=? ORDER BY id DESC');
    $p->execute([$vid, $user['id']]); $projects = $p->fetchAll();
    $imgId = (int)($_GET['img'] ?? 0);
    foreach ($images as $im) if ((int)$im['id'] === $imgId) $current = $im;
    if (!$current && $images) $current = $images[0];
}
$cfg = $current ? ['image' => BASE_URL . '/' . $current['path'], 'imageId' => (int)$current['id'], 'vehicleId' => $vid,
        'state' => $state, 'projectName' => $project['name'] ?? ''] : null;
$headExtra = '<style>.stage-wrap{background:#0c0c0c;border:1px solid var(--line);border-radius:12px;overflow:hidden;touch-action:none}
.tool-btn{width:100%;text-align:left}.tool-btn.active{background:var(--red);border-color:var(--red);color:#fff}
.swatch{width:30px;height:30px;border-radius:50%;border:2px solid #444;cursor:pointer;padding:0}</style>';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <h1 class="mb-0">Car Customizer</h1>
  <form class="d-flex gap-2" method="get">
    <select name="vehicle" class="form-select" onchange="this.form.submit()"><?php foreach ($vehicles as $v): ?>
      <option value="<?= (int)$v['id'] ?>" <?= $v['id'] == $vid ? 'selected' : '' ?>><?= e(vehicle_label($v)) ?></option><?php endforeach; ?></select>
    <?php if (count($images) > 1): ?><select name="img" class="form-select" onchange="this.form.submit()"><?php foreach ($images as $im): ?>
      <option value="<?= (int)$im['id'] ?>" <?= $current && $im['id'] == $current['id'] ? 'selected' : '' ?>>Photo · <?= e($im['view_angle']) ?> #<?= (int)$im['id'] ?></option><?php endforeach; ?></select><?php endif; ?>
  </form>
</div>

<?php if (!$vehicles): ?>
  <div class="mr-card empty">Add a vehicle with a side-view photo in <a href="<?= BASE_URL ?>/modules/garage/?add=1" class="text-white">My Garage</a> first.</div>
<?php elseif (!$cfg): ?>
  <div class="mr-card empty">This vehicle has no photo yet. <a href="<?= BASE_URL ?>/modules/garage/?edit=<?= $vid ?>" class="text-white">Upload one in My Garage</a>; a clear side view works best.</div>
<?php else: ?>
<div class="alert alert-secondary py-2 small mb-3"><i class="bi bi-info-circle me-1"></i>
  <strong>Layer-based editing.</strong> Everything here is real, editable layers drawn over your own photo (paint strokes, wheels, parts, decals). Colours are blended onto the photo with canvas blend modes. These are not AI renders, and the parts are stylised shapes you position yourself.</div>
<div class="row g-3">
  <div class="col-lg-3">
    <div class="mr-card">
      <div class="d-grid gap-2" id="tools">
        <button class="btn btn-outline-light tool-btn active" data-tool="select"><i class="bi bi-cursor me-2"></i>Select / move</button>
        <button class="btn btn-outline-light tool-btn" data-tool="paint"><i class="bi bi-brush me-2"></i>Paint brush</button>
        <button class="btn btn-outline-light tool-btn" data-tool="tint"><i class="bi bi-moon-stars me-2"></i>Window tint</button>
        <button class="btn btn-outline-light tool-btn" data-tool="glow"><i class="bi bi-lightbulb me-2"></i>Glow / ambient light</button>
        <button class="btn btn-outline-light tool-btn" data-tool="rim"><i class="bi bi-record-circle me-2"></i>Place rim</button>
        <button class="btn btn-outline-light tool-btn" data-tool="part"><i class="bi bi-wind me-2"></i>Place body part</button>
        <button class="btn btn-outline-light tool-btn" data-tool="stripe"><i class="bi bi-list me-2"></i>Racing stripes</button>
        <button class="btn btn-outline-light tool-btn" data-tool="text"><i class="bi bi-type me-2"></i>Text decal</button>
        <button class="btn btn-outline-light tool-btn" data-tool="erase"><i class="bi bi-eraser me-2"></i>Remove layer (click it)</button>
      </div>
      <hr>
      <div id="opts">
        <div class="mb-2" data-for="paint tint glow part rim stripe text"><label class="form-label small mb-1">Colour</label>
          <div class="d-flex gap-2 align-items-center"><input type="color" id="color1" value="#e10600" class="form-control form-control-color" title="Primary"><input type="color" id="color2" value="#101010" class="form-control form-control-color" title="Secondary (two-tone)">
          <select id="slot" class="form-select form-select-sm"><option value="1">Use primary</option><option value="2">Use secondary</option></select></div>
          <div class="d-flex flex-wrap gap-2 mt-2" id="swatches"></div></div>
        <div class="mb-2" data-for="paint"><label class="form-label small mb-1">Finish</label>
          <select id="finish" class="form-select form-select-sm"><option value="gloss">Gloss</option><option value="matte">Matte</option><option value="metallic">Metallic</option><option value="pearl">Pearl</option></select></div>
        <div class="mb-2" data-for="paint tint glow erase"><label class="form-label small mb-1">Brush size <span id="sizeVal"></span></label><input type="range" id="size" min="6" max="90" value="34" class="form-range"></div>
        <div class="mb-2" data-for="rim"><label class="form-label small mb-1">Rim design</label>
          <select id="rimDesign" class="form-select form-select-sm"><option value="five">Sport 5-spoke</option><option value="multi">Multi-spoke</option><option value="mesh">Mesh</option><option value="racing">Racing 6-spoke</option></select>
          <label class="form-label small mb-1 mt-2">Rim size <span id="rimVal"></span></label><input type="range" id="rimSize" min="40" max="220" value="110" class="form-range">
          <label class="form-label small mb-1">Tyre profile (sidewall) <span id="tyreVal"></span></label><input type="range" id="tyre" min="4" max="40" value="16" class="form-range">
          <div class="small text-muted">Click on a wheel to place, then drag / resize to fit.</div></div>
        <div class="mb-2" data-for="part"><label class="form-label small mb-1">Body part</label>
          <select id="partType" class="form-select form-select-sm"><option value="spoiler">Spoiler / wing</option><option value="splitter">Front splitter</option><option value="skirt">Side skirt</option><option value="diffuser">Rear diffuser</option><option value="exhaust">Exhaust tips</option><option value="scoop">Hood scoop</option></select>
          <div class="form-check mt-2"><input class="form-check-input" type="checkbox" id="carbon"><label class="form-check-label small" for="carbon">Carbon-look finish</label></div>
          <div class="small text-muted">Click on the car to place, then drag / rotate / resize.</div></div>
        <div class="mb-2" data-for="stripe"><label class="form-label small mb-1">Stripe style</label><select id="stripeType" class="form-select form-select-sm"><option value="dual">Dual racing stripes</option><option value="single">Single stripe</option><option value="accent">Accent line</option></select></div>
        <div class="mb-2" data-for="text"><label class="form-label small mb-1">Decal text</label><input id="decalText" class="form-control form-control-sm" value="MODINOSE"></div>
      </div>
    </div>
  </div>

  <div class="col-lg-9">
    <div class="d-flex flex-wrap gap-2 mb-2">
      <button class="btn btn-outline-light btn-sm" id="undo"><i class="bi bi-arrow-counterclockwise"></i> Undo</button>
      <button class="btn btn-outline-light btn-sm" id="redo"><i class="bi bi-arrow-clockwise"></i> Redo</button>
      <button class="btn btn-outline-light btn-sm" id="reset"><i class="bi bi-trash3"></i> Reset</button>
      <button class="btn btn-outline-light btn-sm" id="compare" title="Hold to see the original"><i class="bi bi-layout-split"></i> Hold: before</button>
      <button class="btn btn-outline-light btn-sm" id="delSel"><i class="bi bi-x-square"></i> Delete selected</button>
      <span class="ms-auto d-flex gap-2">
        <button class="btn btn-outline-light btn-sm" id="dlPng"><i class="bi bi-download"></i> PNG</button>
        <button class="btn btn-outline-light btn-sm" id="dlHd"><i class="bi bi-badge-hd"></i> High-res</button>
        <button class="btn btn-red btn-sm" id="save"><i class="bi bi-save"></i> Save version</button>
      </span>
    </div>
    <div class="stage-wrap" id="stageWrap"><div id="stage"></div></div>
    <div class="small text-muted mt-2" id="status">Loading photo…</div>

    <h3 class="h5 mt-4">Saved versions</h3>
    <?php if (!$projects): ?><div class="empty">No saved versions yet. Click “Save version” to keep this build.</div><?php endif; ?>
    <div class="row g-2">
    <?php foreach ($projects as $pr): ?>
      <div class="col-6 col-md-4 col-xl-3"><div class="mr-card p-2 h-100">
        <?php if ($pr['thumb_path']): ?><img class="vehicle-thumb mb-2" src="<?= url_of($pr['thumb_path']) ?>" alt=""><?php endif; ?>
        <div class="small fw-semibold"><?= e($pr['name']) ?></div><div class="text-muted" style="font-size:.7rem"><?= e($pr['created_at']) ?></div>
        <div class="d-flex gap-1 mt-2"><a class="btn btn-sm btn-outline-light" href="?project=<?= (int)$pr['id'] ?>">Open</a>
        <button class="btn btn-sm btn-outline-danger" data-del-project="<?= (int)$pr['id'] ?>"><i class="bi bi-trash"></i></button></div>
      </div></div>
    <?php endforeach; ?>
    </div>
  </div>
</div>
<?php
$footExtra = '<script>window.MR_CUSTOMIZER=' . json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>
<script src="https://cdn.jsdelivr.net/npm/konva@9.3.14/konva.min.js"></script>
<script src="' . BASE_URL . '/assets/js/customizer.js"></script>';
endif;
require __DIR__ . '/../../includes/footer.php'; ?>
