<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_roles(['super_admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/digital-tuckshop/pages/users.php');
}

$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$roleId = (int) ($_POST['role_id'] ?? 0);
$password = $_POST['password'] ?? '';

if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
    flash('danger', 'Enter a valid name, email, and password with at least 6 characters.');
    redirect('/digital-tuckshop/pages/users.php');
}

try {
    $role = fetch_one('SELECT * FROM roles WHERE id = ?', [$roleId]);
    if (!$role) {
        throw new RuntimeException('Invalid role.');
    }

    db()->beginTransaction();
    execute_query(
        'INSERT INTO users (role_id, full_name, email, phone, password_hash) VALUES (?, ?, ?, ?, ?)',
        [$roleId, $fullName, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]
    );
    $newUserId = (int) db()->lastInsertId();

    if ($role['name'] === 'parent') {
        execute_query('INSERT INTO parents (user_id) VALUES (?)', [$newUserId]);
    }

    if ($role['name'] === 'student') {
        $studentCode = 'STD-' . str_pad((string) $newUserId, 3, '0', STR_PAD_LEFT);
        execute_query(
            'INSERT INTO students (user_id, student_code, class_name) VALUES (?, ?, "Unassigned")',
            [$newUserId, $studentCode]
        );
        execute_query('INSERT INTO wallets (student_id, balance) VALUES (?, 0)', [(int) db()->lastInsertId()]);
    }

    log_activity((int) $user['id'], 'create_user', 'Created user ' . $email);
    db()->commit();
    flash('success', 'User created successfully.');
} catch (Throwable $exception) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    flash('danger', 'Could not create user. The email may already exist.');
}

redirect('/digital-tuckshop/pages/users.php');
