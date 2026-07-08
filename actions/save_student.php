<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_roles(['super_admin', 'admin']);

$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$studentCode = trim($_POST['student_code'] ?? '');
$className = trim($_POST['class_name'] ?? '');
$cardId = trim($_POST['card_id'] ?? '');
$pin = trim($_POST['pin'] ?? '');
$spendingLimit = $_POST['spending_limit'] !== '' ? (float) $_POST['spending_limit'] : null;
$parentId = $_POST['parent_id'] !== '' ? (int) $_POST['parent_id'] : null;
$password = $_POST['password'] ?? '';

if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $studentCode === '' || $className === '' || strlen($password) < 6) {
    flash('danger', 'Enter valid student details.');
    redirect('/digital-tuckshop/pages/students.php');
}

try {
    db()->beginTransaction();
    execute_query(
        'INSERT INTO users (role_id, full_name, email, password_hash) VALUES ((SELECT id FROM roles WHERE name = "student"), ?, ?, ?)',
        [$fullName, $email, password_hash($password, PASSWORD_DEFAULT)]
    );
    $userId = (int) db()->lastInsertId();

    execute_query(
        'INSERT INTO students (user_id, student_code, class_name, card_id, pin_hash, spending_limit) VALUES (?, ?, ?, ?, ?, ?)',
        [
            $userId,
            $studentCode,
            $className,
            $cardId !== '' ? $cardId : null,
            $pin !== '' ? password_hash($pin, PASSWORD_DEFAULT) : null,
            $spendingLimit,
        ]
    );
    $studentId = (int) db()->lastInsertId();
    execute_query('INSERT INTO wallets (student_id, balance) VALUES (?, 0)', [$studentId]);

    if ($parentId) {
        execute_query('INSERT INTO parent_student (parent_id, student_id) VALUES (?, ?)', [$parentId, $studentId]);
    }

    log_activity((int) $user['id'], 'create_student', 'Registered student ' . $studentCode);
    db()->commit();
    flash('success', 'Student registered successfully.');
} catch (Throwable $exception) {
    db()->rollBack();
    flash('danger', 'Could not register student. Check duplicate email, student ID, or card ID.');
}

redirect('/digital-tuckshop/pages/students.php');
