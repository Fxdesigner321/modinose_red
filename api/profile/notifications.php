<?php
require_once __DIR__ . '/../../includes/auth.php';
api_guard();
db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([current_user()['id']]);
json_out(['ok' => true]);
