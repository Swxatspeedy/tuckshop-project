<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_roles(['super_admin']);

$userId = (int) ($_POST['user_id'] ?? 0);
$target = fetch_one('SELECT * FROM users WHERE id = ?', [$userId]);

if ($target && (int) $target['id'] !== (int) $user['id']) {
    execute_query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash('password', PASSWORD_DEFAULT), $userId]);
    log_activity((int) $user['id'], 'reset_password', 'Reset password for user #' . $userId);
    flash('success', 'Password reset to: password');
}

redirect('/digital-tuckshop/pages/users.php');
