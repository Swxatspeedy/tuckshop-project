<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_roles(['parent']);

$parent = parent_for_user((int) $user['id']);
$studentId = (int) ($_POST['student_id'] ?? 0);
$amount = (float) ($_POST['amount'] ?? 0);
$note = trim($_POST['note'] ?? '');

$linked = $parent ? fetch_one('SELECT 1 FROM parent_student WHERE parent_id = ? AND student_id = ?', [$parent['id'], $studentId]) : null;
if (!$linked || $amount <= 0) {
    flash('danger', 'Invalid funding request.');
    redirect('/digital-tuckshop/pages/wallet.php');
}

execute_query(
    'INSERT INTO funding_requests (parent_id, student_id, amount, note) VALUES (?, ?, ?, ?)',
    [$parent['id'], $studentId, $amount, $note]
);
log_activity((int) $user['id'], 'request_funding', 'Requested funding of ' . $amount);
flash('success', 'Funding request submitted for admin approval.');
redirect('/digital-tuckshop/pages/wallet.php');
