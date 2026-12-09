<?php
require_once __DIR__ . '/../../includes/auth.php';
$in = api_guard(); $uid = current_user()['id']; $pdo = db();
$action = $in['action'] ?? 'save';

if ($action === 'delete') {
    $s = $pdo->prepare('SELECT thumb_path FROM customization_projects WHERE id=? AND user_id=?');
    $s->execute([(int)($in['id'] ?? 0), $uid]);
    if ($r = $s->fetch()) { if ($r['thumb_path']) @unlink(__DIR__ . '/../../' . $r['thumb_path']); }
    $pdo->prepare('DELETE FROM customization_projects WHERE id=? AND user_id=?')->execute([(int)($in['id'] ?? 0), $uid]);
    json_out(['ok' => true]);
}

$vid = (int)($in['vehicle_id'] ?? 0);
$chk = $pdo->prepare('SELECT 1 FROM vehicles WHERE id=? AND user_id=?'); $chk->execute([$vid, $uid]);
if (!$chk->fetch()) json_out(['error' => 'Vehicle not found.'], 404);
$name = trim((string)($in['name'] ?? '')) ?: 'Untitled build';
$state = json_encode($in['state'] ?? null);
if (!is_array($in['state'] ?? null) || strlen($state) > 1500000) json_out(['error' => 'Project data is invalid or too large.'], 422);
$thumb = isset($in['thumb']) ? dataurl_save((string)$in['thumb'], 'modifications') : null;
$pdo->prepare('INSERT INTO customization_projects (user_id,vehicle_id,name,state_json,thumb_path) VALUES (?,?,?,?,?)')
    ->execute([$uid, $vid, mb_substr($name, 0, 80), $state, $thumb]);
json_out(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
