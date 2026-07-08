<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_roles(['parent']);

$parent = parent_for_user((int) $user['id']);
$studentId = (int) ($_POST['student_id'] ?? 0);
$limit = $_POST['spending_limit'] !== '' ? (float) $_POST['spending_limit'] : null;
$linked = $parent ? fetch_one('SELECT 1 FROM parent_student WHERE parent_id = ? AND student_id = ?', [$parent['id'], $studentId]) : null;

if (!$linked || ($limit !== null && $limit < 0)) {
    flash('danger', 'Invalid spending limit.');
    redirect('/digital-tuckshop/pages/wallet.php');
}

execute_query('UPDATE students SET spending_limit = ? WHERE id = ?', [$limit, $studentId]);
log_activity((int) $user['id'], 'set_spending_limit', 'Updated spending limit');
flash('success', 'Spending limit updated.');
redirect('/digital-tuckshop/pages/wallet.php');
