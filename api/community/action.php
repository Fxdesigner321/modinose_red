<?php
require_once __DIR__ . '/../../includes/auth.php';
$in = api_guard(); $me = current_user(); $uid = (int)$me['id']; $pdo = db();
$act = $in['action'] ?? ''; $pid = (int)($in['post_id'] ?? 0);

function post_owner(PDO $pdo, int $pid): ?int { $s = $pdo->prepare('SELECT user_id FROM community_posts WHERE id=?'); $s->execute([$pid]); $r = $s->fetch(); return $r ? (int)$r['user_id'] : null; }
function toggle(PDO $pdo, string $table, int $pid, int $uid): bool {
    $d = $pdo->prepare("DELETE FROM $table WHERE post_id=? AND user_id=?"); $d->execute([$pid, $uid]);
    if ($d->rowCount()) return false;
    $pdo->prepare("INSERT INTO $table (post_id,user_id) VALUES (?,?)")->execute([$pid, $uid]); return true;
}

if ($act === 'like' || $act === 'save') {
    $owner = post_owner($pdo, $pid); if ($owner === null) json_out(['error' => 'Post not found'], 404);
    $table = $act === 'like' ? 'post_likes' : 'post_saves'; $on = toggle($pdo, $table, $pid, $uid);
    if ($act === 'like' && $on && $owner !== $uid) notify($owner, 'likes', $me['username'] . ' liked your post.');
    $c = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE post_id=?"); $c->execute([$pid]);
    json_out(['on' => $on, 'count' => (int)$c->fetchColumn()]);
}
if ($act === 'comment') {
    $body = trim((string)($in['body'] ?? '')); $owner = post_owner($pdo, $pid);
    if ($owner === null) json_out(['error' => 'Post not found'], 404);
    if ($body === '' || mb_strlen($body) > 1000) json_out(['error' => 'Comment must be 1-1000 characters.'], 422);
    $pdo->prepare('INSERT INTO post_comments (post_id,user_id,body) VALUES (?,?,?)')->execute([$pid, $uid, $body]);
    if ($owner !== $uid) notify($owner, 'comments', $me['username'] . ' commented on your post.');
    json_out(['username' => $me['username'], 'body' => $body]);
}
if ($act === 'follow') {
    $target = (int)($in['user_id'] ?? 0);
    if ($target === $uid || $target <= 0) json_out(['error' => 'Invalid user'], 422);
    $ex = $pdo->prepare('SELECT 1 FROM users WHERE id=?'); $ex->execute([$target]); if (!$ex->fetch()) json_out(['error' => 'User not found'], 404);
    $d = $pdo->prepare('DELETE FROM user_followers WHERE follower_id=? AND followed_id=?'); $d->execute([$uid, $target]);
    if ($d->rowCount()) json_out(['on' => false]);
    $pdo->prepare('INSERT INTO user_followers (follower_id,followed_id) VALUES (?,?)')->execute([$uid, $target]);
    notify($target, 'follows', $me['username'] . ' started following you.');
    json_out(['on' => true]);
}
if ($act === 'delete_post') {
    $s = $pdo->prepare('SELECT path FROM post_images pi JOIN community_posts p ON p.id=pi.post_id WHERE p.id=? AND p.user_id=?'); $s->execute([$pid, $uid]);
    foreach ($s->fetchAll() as $r) @unlink(__DIR__ . '/../../' . $r['path']);
    $pdo->prepare('DELETE FROM community_posts WHERE id=? AND user_id=?')->execute([$pid, $uid]);
    json_out(['ok' => true]);
}
json_out(['error' => 'Unknown action'], 400);
