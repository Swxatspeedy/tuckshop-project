<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash(): void
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($flash['type']) . '">' . e($flash['message']) . '</div>';
    }
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    return fetch_one(
        'SELECT users.*, roles.name AS role_name, roles.label AS role_label
         FROM users
         JOIN roles ON roles.id = users.role_id
         WHERE users.id = ? AND users.status = "active"',
        [$_SESSION['user_id']]
    );
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect('/digital-tuckshop/index.php');
    }

    return $user;
}

function has_role(array $roles): bool
{
    $user = current_user();
    return $user && in_array($user['role_name'], $roles, true);
}

function require_roles(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role_name'], $roles, true)) {
        flash('danger', 'You are not allowed to access that page.');
        redirect('/digital-tuckshop/pages/dashboard.php');
    }

    return $user;
}

function log_activity(int $userId, string $action, string $details = ''): void
{
    execute_query(
        'INSERT INTO activity_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())',
        [$userId, $action, $details]
    );
}

function money(float $amount): string
{
    return 'N' . number_format($amount, 2);
}

function student_for_user(int $userId): ?array
{
    return fetch_one('SELECT * FROM students WHERE user_id = ?', [$userId]);
}

function parent_for_user(int $userId): ?array
{
    return fetch_one('SELECT * FROM parents WHERE user_id = ?', [$userId]);
}

function page_allowed(string $page, string $role): bool
{
    $access = [
        'dashboard.php' => ['super_admin', 'admin', 'parent', 'student', 'cashier'],
        'users.php' => ['super_admin'],
        'students.php' => ['super_admin', 'admin'],
        'parents.php' => ['super_admin', 'admin'],
        'wallet.php' => ['super_admin', 'admin', 'parent', 'student'],
        'items.php' => ['super_admin', 'admin', 'parent', 'student', 'cashier'],
        'orders.php' => ['super_admin', 'admin', 'parent', 'student', 'cashier'],
        'sales.php' => ['super_admin', 'admin', 'cashier'],
        'reports.php' => ['super_admin', 'admin', 'cashier'],
        'settings.php' => ['super_admin'],
    ];

    return in_array($role, $access[$page] ?? [], true);
}
