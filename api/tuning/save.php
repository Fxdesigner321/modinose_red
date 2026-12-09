<?php
require_once __DIR__ . '/../../includes/auth.php';
$in = api_guard(); $uid = current_user()['id']; $pdo = db();
if (($in['action'] ?? '') === 'delete') {
    $pdo->prepare('DELETE FROM tuning_configs WHERE id=? AND user_id=?')->execute([(int)$in['id'], $uid]); json_out(['ok' => true]);
}
$p = $in['params'] ?? null;
if (!is_array($p)) json_out(['error' => 'Invalid data'], 422);
$clean = ['profile' => in_array($p['profile'] ?? '', ['daily','sport','performance','track'], true) ? $p['profile'] : 'daily',
  'stockHp' => max(20, min(2000, (float)($p['stockHp'] ?? 150))), 'redline' => max(3000, min(14000, (float)($p['redline'] ?? 6500))),
  'timing' => max(-5, min(8, (float)($p['timing'] ?? 0))), 'afr' => max(10.5, min(15.5, (float)($p['afr'] ?? 14.7))),
  'throttle' => max(-20, min(60, (float)($p['throttle'] ?? 0))), 'revlimit' => max(-500, min(1000, (float)($p['revlimit'] ?? 0)))];
$vid = (int)($in['vehicle_id'] ?? 0) ?: null;
if ($vid) { $c = $pdo->prepare('SELECT 1 FROM vehicles WHERE id=? AND user_id=?'); $c->execute([$vid, $uid]); if (!$c->fetch()) $vid = null; }
$pdo->prepare('INSERT INTO tuning_configs (user_id,vehicle_id,name,params_json) VALUES (?,?,?,?)')
    ->execute([$uid, $vid, mb_substr(trim((string)($in['name'] ?? '')) ?: 'Tune', 0, 80), json_encode($clean)]);
json_out(['ok' => true]);
