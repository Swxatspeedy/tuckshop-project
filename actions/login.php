<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/digital-tuckshop/index.php');
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$user = fetch_one(
    'SELECT users.*, roles.name AS role_name
     FROM users
     JOIN roles ON roles.id = users.role_id
     WHERE users.email = ?',
    [$email]
);

if (!$user || $user['status'] !== 'active' || !password_verify($password, $user['password_hash'])) {
    flash('danger', 'Invalid login details or disabled account.');
    redirect('/digital-tuckshop/index.php');
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
log_activity((int) $user['id'], 'login', 'User logged in');

redirect('/digital-tuckshop/pages/dashboard.php');
