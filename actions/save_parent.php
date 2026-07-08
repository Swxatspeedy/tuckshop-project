<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_roles(['super_admin', 'admin']);

$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');
$password = $_POST['password'] ?? '';

if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
    flash('danger', 'Enter a valid parent name, email, and password.');
    redirect('/digital-tuckshop/pages/parents.php');
}

try {
    db()->beginTransaction();
    execute_query(
        'INSERT INTO users (role_id, full_name, email, phone, password_hash) VALUES ((SELECT id FROM roles WHERE name = "parent"), ?, ?, ?, ?)',
        [$fullName, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]
    );
    $userId = (int) db()->lastInsertId();
    execute_query('INSERT INTO parents (user_id, address) VALUES (?, ?)', [$userId, $address]);
    log_activity((int) $user['id'], 'create_parent', 'Registered parent ' . $email);
    db()->commit();
    flash('success', 'Parent registered successfully.');
} catch (Throwable $exception) {
    db()->rollBack();
    flash('danger', 'Could not register parent. Check for duplicate email.');
}

redirect('/digital-tuckshop/pages/parents.php');
