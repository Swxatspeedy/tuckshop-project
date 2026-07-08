<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_roles(['super_admin']);

$userId = (int) ($_POST['user_id'] ?? 0);
$target = fetch_one('SELECT * FROM users WHERE id = ?', [$userId]);

if ($target && (int) $target['id'] !== (int) $user['id']) {
    $newStatus = $target['status'] === 'active' ? 'disabled' : 'active';
    execute_query('UPDATE users SET status = ? WHERE id = ?', [$newStatus, $userId]);
    log_activity((int) $user['id'], 'toggle_user', 'Changed user status to ' . $newStatus);
    flash('success', 'User status updated.');
}

redirect('/digital-tuckshop/pages/users.php');
