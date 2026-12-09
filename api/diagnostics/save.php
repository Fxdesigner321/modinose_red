<?php
require_once __DIR__ . '/../../includes/auth.php';
$in = api_guard(); $uid = current_user()['id']; $pdo = db();
if (($in['action'] ?? '') === 'delete') {
    $pdo->prepare('DELETE FROM diagnostic_reports WHERE id=? AND user_id=?')->execute([(int)$in['id'], $uid]);
    json_out(['ok' => true]);
}
$source = ($in['source'] ?? '') === 'obd2' ? 'obd2' : 'demo';
$vid = (int)($in['vehicle_id'] ?? 0) ?: null;
if ($vid) { $c = $pdo->prepare('SELECT 1 FROM vehicles WHERE id=? AND user_id=?'); $c->execute([$vid, $uid]); if (!$c->fetch()) $vid = null; }
$dtcs = array_values(array_filter(array_map('strval', (array)($in['dtcs'] ?? [])), fn($c) => preg_match('/^[PCBU][0-9A-F]{4}$/', $c)));
$live = array_intersect_key((array)($in['live'] ?? []), array_flip(['rpm','speed','coolant','throttle','iat','o2','fuel','voltage']));
$pdo->prepare('INSERT INTO diagnostic_reports (user_id,vehicle_id,source,adapter,dtcs,live_json) VALUES (?,?,?,?,?,?)')
    ->execute([$uid, $vid, $source, mb_substr((string)($in['adapter'] ?? ''), 0, 100) ?: null, json_encode($dtcs), json_encode($live)]);
json_out(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
