<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
if (session_status() === PHP_SESSION_NONE) session_start();

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect(string $path): never { header('Location: ' . BASE_URL . $path); exit; }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('Invalid CSRF token.'); }
}

function flash(?string $msg = null, string $type = 'success') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

function current_user() {
    static $u = null;
    if ($u === null) {
        $u = false;
        if (!empty($_SESSION['uid'])) {
            $s = db()->prepare('SELECT u.id,u.username,u.email,p.display_name,p.avatar_path FROM users u
                                LEFT JOIN user_profiles p ON p.user_id=u.id WHERE u.id=?');
            $s->execute([$_SESSION['uid']]);
            $u = $s->fetch() ?: false;
        }
    }
    return $u;
}
function require_login(): void { if (!current_user()) redirect('/login.php'); }

/** Validates and stores an uploaded image. Returns relative path or null. */
function save_image(array $file, string $subdir): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > MAX_UPLOAD_BYTES) throw new RuntimeException('Image must be under 5 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) throw new RuntimeException('Only JPG, PNG or WebP images are allowed.');
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . "/$subdir/$name")) throw new RuntimeException('Upload failed.');
    return "uploads/$subdir/$name";
}


function url_of(?string $path): string { return $path ? BASE_URL . '/' . e($path) : ''; }
function avatar(string $username, ?string $path, int $px = 38): string {
    if ($path) return '<img class="mr-avatar" style="width:'.$px.'px;height:'.$px.'px;object-fit:cover" src="'.url_of($path).'" alt="">';
    return '<div class="mr-avatar" style="width:'.$px.'px;height:'.$px.'px">'.e(strtoupper($username[0] ?? '?')).'</div>';
}
function json_out(array $d, int $code = 200): never {
    http_response_code($code); header('Content-Type: application/json'); echo json_encode($d); exit;
}
/** For JSON APIs: login + POST + CSRF header. Returns decoded JSON body. */
function api_guard(): array {
    header('Content-Type: application/json');
    if (!current_user()) json_out(['error' => 'Please log in again.'], 401);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'POST only'], 405);
    if (!hash_equals($_SESSION['csrf'] ?? '', $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) json_out(['error' => 'Bad CSRF token'], 419);
    $in = json_decode(file_get_contents('php://input'), true);
    return is_array($in) ? $in : [];
}
function user_vehicles(int $uid): array {
    $s = db()->prepare('SELECT * FROM vehicles WHERE user_id=? ORDER BY is_primary DESC, id DESC');
    $s->execute([$uid]); return $s->fetchAll();
}
function vehicle_label(array $v): string { return trim(($v['year'] ?: '') . ' ' . $v['make'] . ' ' . $v['model']); }
function notify(int $uid, string $kind, string $msg): void {
    if (!in_array($kind, ['likes','comments','follows'], true)) return;
    $s = db()->prepare("SELECT notify_$kind FROM user_preferences WHERE user_id=?");
    $s->execute([$uid]); $r = $s->fetch();
    if ($r && !(int)$r["notify_$kind"]) return;
    db()->prepare('INSERT INTO notifications (user_id,message) VALUES (?,?)')->execute([$uid, mb_substr($msg, 0, 250)]);
}
function get_prefs(int $uid): array {
    $s = db()->prepare('SELECT * FROM user_preferences WHERE user_id=?'); $s->execute([$uid]);
    return $s->fetch() ?: ['favorite_brands'=>'','profile_public'=>1,'garage_public'=>1,'notify_likes'=>1,'notify_comments'=>1,'notify_follows'=>1];
}
function dataurl_save(string $dataUrl, string $subdir, int $maxBytes = 600000): ?string {
    if (!preg_match('#^data:image/(jpeg|png);base64,#', $dataUrl, $m)) return null;
    $bin = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
    if ($bin === false || strlen($bin) > $maxBytes) return null;
    $ext = $m[1] === 'png' ? 'png' : 'jpg';
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    file_put_contents(UPLOAD_DIR . "/$subdir/$name", $bin);
    return "uploads/$subdir/$name";
}

const COMMUNITY_CATEGORIES = ['Honda','Toyota','BMW','Mercedes','Japanese Cars','Modified Cars','Racing','Engine Performance','Diagnostics','Car Photography'];
/** Fetch decorated posts. $where is a trusted SQL fragment with positional params in $params. */
function fetch_posts(string $where, array $params, int $viewer, int $limit = 30): array {
    $sql = "SELECT p.*, u.username, pr.avatar_path,
      (SELECT COUNT(*) FROM post_likes WHERE post_id=p.id) likes, (SELECT COUNT(*) FROM post_comments WHERE post_id=p.id) comments,
      EXISTS(SELECT 1 FROM post_likes WHERE post_id=p.id AND user_id=?) liked, EXISTS(SELECT 1 FROM post_saves WHERE post_id=p.id AND user_id=?) saved,
      EXISTS(SELECT 1 FROM user_followers WHERE follower_id=? AND followed_id=p.user_id) following
      FROM community_posts p JOIN users u ON u.id=p.user_id LEFT JOIN user_profiles pr ON pr.user_id=u.id WHERE $where ORDER BY p.id DESC LIMIT " . (int)$limit;
    $s = db()->prepare($sql); $s->execute(array_merge([$viewer, $viewer, $viewer], $params)); $posts = $s->fetchAll();
    foreach ($posts as &$p) {
        $i = db()->prepare('SELECT path FROM post_images WHERE post_id=? ORDER BY id'); $i->execute([$p['id']]); $p['images'] = array_column($i->fetchAll(), 'path');
        $c = db()->prepare('SELECT c.body,u.username FROM post_comments c JOIN users u ON u.id=c.user_id WHERE c.post_id=? ORDER BY c.id LIMIT 50'); $c->execute([$p['id']]); $p['cmts'] = $c->fetchAll();
    }
    return $posts;
}
