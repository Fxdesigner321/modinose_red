<?php
$pageTitle = 'My Garage'; $active = 'garage';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
$user = current_user(); $pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    $vid = (int)($_POST['id'] ?? 0);
    try {
        if ($act === 'delete') {
            $f = $pdo->prepare('SELECT i.path FROM vehicle_images i JOIN vehicles v ON v.id=i.vehicle_id WHERE v.id=? AND v.user_id=?');
            $f->execute([$vid, $user['id']]);
            foreach ($f->fetchAll() as $r) @unlink(__DIR__ . '/../../' . $r['path']);
            $pdo->prepare('DELETE FROM vehicles WHERE id=? AND user_id=?')->execute([$vid, $user['id']]);
            flash('Vehicle deleted.');
        } elseif ($act === 'save') {
            $make = trim($_POST['make'] ?? ''); $model = trim($_POST['model'] ?? '');
            if ($make === '' || $model === '') throw new RuntimeException('Make and model are required.');
            $year = $_POST['year'] !== '' ? (int)$_POST['year'] : null;
            if ($year !== null && ($year < 1900 || $year > (int)date('Y') + 1)) throw new RuntimeException('Enter a valid year.');
            $vals = [mb_substr($make,0,60), mb_substr($model,0,60), mb_substr(trim($_POST['generation'] ?? ''),0,60) ?: null, $year,
                     mb_substr(trim($_POST['body_type'] ?? ''),0,40) ?: null, mb_substr(trim($_POST['color'] ?? ''),0,40) ?: null,
                     mb_substr(trim($_POST['engine'] ?? ''),0,80) ?: null, mb_substr(trim($_POST['nickname'] ?? ''),0,60) ?: null,
                     mb_substr(trim($_POST['notes'] ?? ''),0,2000) ?: null];
            if ($vid) {
                $chk = $pdo->prepare('SELECT 1 FROM vehicles WHERE id=? AND user_id=?'); $chk->execute([$vid, $user['id']]);
                if (!$chk->fetch()) throw new RuntimeException('Vehicle not found.');
                $pdo->prepare('UPDATE vehicles SET make=?,model=?,generation=?,year=?,body_type=?,color=?,engine=?,nickname=?,notes=? WHERE id=? AND user_id=?')
                    ->execute([...$vals, $vid, $user['id']]);
            } else {
                $first = !$pdo->query('SELECT 1 FROM vehicles WHERE user_id=' . (int)$user['id'])->fetch();
                $pdo->prepare('INSERT INTO vehicles (make,model,generation,year,body_type,color,engine,nickname,notes,user_id,is_primary) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([...$vals, $user['id'], $first ? 1 : 0]);
                $vid = (int)$pdo->lastInsertId();
            }
            if (!empty($_FILES['photo']['name'])) {
                $path = save_image($_FILES['photo'], 'vehicles');
                if ($path) $pdo->prepare('INSERT INTO vehicle_images (vehicle_id,path,view_angle) VALUES (?,?,?)')
                    ->execute([$vid, $path, in_array($_POST['angle'] ?? '', ['front','rear','side','interior']) ? $_POST['angle'] : 'side']);
            }
            flash('Vehicle saved.');
        } elseif ($act === 'primary') {
            $pdo->prepare('UPDATE vehicles SET is_primary = (id = ?) WHERE user_id = ?')->execute([$vid, $user['id']]);
            flash('Primary vehicle updated.');
        }
    } catch (RuntimeException $ex) { flash($ex->getMessage(), 'danger'); }
    redirect('/modules/garage/');
}

$edit = null;
if (isset($_GET['edit'])) { $s = $pdo->prepare('SELECT * FROM vehicles WHERE id=? AND user_id=?'); $s->execute([(int)$_GET['edit'], $user['id']]); $edit = $s->fetch() ?: null; }
$showForm = $edit || isset($_GET['add']);
$list = $pdo->prepare('SELECT v.*, (SELECT path FROM vehicle_images i WHERE i.vehicle_id=v.id ORDER BY i.id LIMIT 1) AS img FROM vehicles v WHERE v.user_id=? ORDER BY v.is_primary DESC, v.id DESC');
$list->execute([$user['id']]); $vehicles = $list->fetchAll();
$f = fn($k) => e($edit[$k] ?? '');
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="mb-0">My Garage</h1>
  <a href="?add=1" class="btn btn-red"><i class="bi bi-plus-lg me-1"></i> Add vehicle</a>
</div>

<?php if ($showForm): ?>
<div class="mr-card mb-4">
  <h3 class="h5 mb-3"><?= $edit ? 'Edit vehicle' : 'Add vehicle' ?></h3>
  <form method="post" enctype="multipart/form-data" class="row g-3"><?= csrf_field() ?>
    <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="col-md-4"><label class="form-label">Make *</label><input name="make" class="form-control" value="<?= $f('make') ?>" required></div>
    <div class="col-md-4"><label class="form-label">Model *</label><input name="model" class="form-control" value="<?= $f('model') ?>" required></div>
    <div class="col-md-4"><label class="form-label">Generation</label><input name="generation" class="form-control" value="<?= $f('generation') ?>"></div>
    <div class="col-md-3"><label class="form-label">Year</label><input type="number" name="year" class="form-control" value="<?= $f('year') ?>"></div>
    <div class="col-md-3"><label class="form-label">Body type</label><input name="body_type" class="form-control" value="<?= $f('body_type') ?>" placeholder="Sedan, Coupe…"></div>
    <div class="col-md-3"><label class="form-label">Colour</label><input name="color" class="form-control" value="<?= $f('color') ?>"></div>
    <div class="col-md-3"><label class="form-label">Engine <span class="text-muted small">(you confirm)</span></label><input name="engine" class="form-control" value="<?= $f('engine') ?>"></div>
    <div class="col-md-4"><label class="form-label">Nickname</label><input name="nickname" class="form-control" value="<?= $f('nickname') ?>"></div>
    <div class="col-md-4"><label class="form-label">Photo (JPG/PNG/WebP, 5 MB)</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control" data-preview="#prev"></div>
    <div class="col-md-4"><label class="form-label">Photo angle</label><select name="angle" class="form-select"><option>side</option><option>front</option><option>rear</option><option>interior</option></select></div>
    <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"><?= $f('notes') ?></textarea></div>
    <div class="col-12"><img id="prev" class="vehicle-thumb d-none" style="max-width:320px" alt="Preview"></div>
    <div class="col-12 d-flex gap-2"><button class="btn btn-red">Save vehicle</button><a href="<?= BASE_URL ?>/modules/garage/" class="btn btn-outline-light">Cancel</a></div>
  </form>
</div>
<?php endif; ?>

<?php if (!$vehicles): ?>
  <div class="mr-card empty"><i class="bi bi-car-front fs-1"></i><p class="mt-2 mb-0">Your garage is empty. Add your first vehicle above.</p></div>
<?php else: ?>
<div class="row g-3">
<?php foreach ($vehicles as $v): $name = trim(($v['year'] ?: '') . ' ' . $v['make'] . ' ' . $v['model']); ?>
  <div class="col-md-6 col-xl-4 col-vehicle"><div class="mr-card h-100" data-vehicle-name="<?= e(strtolower($name . ' ' . $v['nickname'])) ?>">
    <?php if ($v['img']): ?><img class="vehicle-thumb mb-3" src="<?= BASE_URL . '/' . e($v['img']) ?>" alt=""><?php else: ?><div class="vehicle-thumb mb-3 d-grid place-items-center text-muted" style="place-items:center"><i class="bi bi-image fs-1"></i></div><?php endif; ?>
    <div class="d-flex justify-content-between align-items-start">
      <div><h3 class="h5 mb-0"><?= e($name) ?></h3><div class="text-muted small"><?= e(implode(' · ', array_filter([$v['nickname'], $v['generation'], $v['body_type'], $v['color']]))) ?></div></div>
      <?php if ($v['is_primary']): ?><span class="badge bg-danger">Primary</span><?php endif; ?>
    </div>
    <?php if ($v['engine']): ?><div class="small mt-2"><i class="bi bi-gear-wide-connected me-1"></i><?= e($v['engine']) ?></div><?php endif; ?>
    <div class="d-flex flex-wrap gap-2 mt-3">
      <a class="btn btn-sm btn-outline-light" href="?edit=<?= (int)$v['id'] ?>"><i class="bi bi-pencil"></i> Edit</a>
      <?php if (!$v['is_primary']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="primary"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>"><button class="btn btn-sm btn-outline-light">Make primary</button></form><?php endif; ?>
      <form method="post" onsubmit="return confirm('Delete this vehicle and its photos?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
    </div>
  </div></div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
