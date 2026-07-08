<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_roles(['super_admin', 'admin', 'cashier']);

$orderId = (int) ($_POST['order_id'] ?? 0);
$identifier = trim($_POST['identifier'] ?? '');

try {
    db()->beginTransaction();
    $order = fetch_one(
        'SELECT o.*, s.student_code, s.card_id, s.pin_hash
         FROM orders o
         JOIN students s ON s.id = o.student_id
         WHERE o.id = ? FOR UPDATE',
        [$orderId]
    );
    if (!$order) {
        throw new RuntimeException('Order not found.');
    }
    if ($order['status'] === 'collected') {
        throw new RuntimeException('This order has already been collected.');
    }
    if ($order['status'] === 'cancelled') {
        throw new RuntimeException('Cancelled orders cannot be collected.');
    }

    $matchesCode = hash_equals((string) $order['student_code'], $identifier);
    $matchesCard = $order['card_id'] && hash_equals((string) $order['card_id'], $identifier);
    $matchesPin = $order['pin_hash'] && password_verify($identifier, $order['pin_hash']);
    if (!$matchesCode && !$matchesCard && !$matchesPin) {
        throw new RuntimeException('Student identifier did not match.');
    }

    execute_query('UPDATE orders SET status = "collected", collected_by = ?, collected_at = NOW() WHERE id = ?', [$user['id'], $orderId]);
    log_activity((int) $user['id'], 'collect_order', 'Collected order #' . $orderId);
    db()->commit();
    flash('success', 'Order marked as collected.');
} catch (Throwable $exception) {
    db()->rollBack();
    flash('danger', $exception->getMessage());
}

redirect('/digital-tuckshop/pages/orders.php');
