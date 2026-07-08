<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_roles(['parent']);

$parent = parent_for_user((int) $user['id']);
$studentId = (int) ($_POST['student_id'] ?? 0);
$orderDate = $_POST['order_date'] ?? date('Y-m-d');
$quantities = $_POST['qty'] ?? [];

if (!$parent || !fetch_one('SELECT 1 FROM parent_student WHERE parent_id = ? AND student_id = ?', [$parent['id'], $studentId])) {
    flash('danger', 'You can only order for your linked child.');
    redirect('/digital-tuckshop/pages/orders.php');
}

try {
    db()->beginTransaction();

    $student = fetch_one('SELECT * FROM students WHERE id = ?', [$studentId]);
    $wallet = fetch_one('SELECT * FROM wallets WHERE student_id = ? FOR UPDATE', [$studentId]);
    $selected = [];
    $total = 0.0;

    foreach ($quantities as $itemId => $qty) {
        $qty = (int) $qty;
        if ($qty <= 0) {
            continue;
        }
        $item = fetch_one('SELECT * FROM items WHERE id = ? AND status = "available" FOR UPDATE', [(int) $itemId]);
        if (!$item) {
            throw new RuntimeException('One selected item is unavailable.');
        }
        if ((int) $item['stock_quantity'] < $qty) {
            throw new RuntimeException($item['name'] . ' does not have enough stock.');
        }
        $lineTotal = (float) $item['price'] * $qty;
        $selected[] = ['item' => $item, 'qty' => $qty, 'line_total' => $lineTotal];
        $total += $lineTotal;
    }

    if ($total <= 0) {
        throw new RuntimeException('Select at least one item.');
    }
    if ((float) $wallet['balance'] < $total) {
        throw new RuntimeException('Wallet balance is insufficient.');
    }
    if ($student['spending_limit'] !== null && $total > (float) $student['spending_limit']) {
        throw new RuntimeException('Order total is above the student spending limit.');
    }

    execute_query(
        'INSERT INTO orders (student_id, parent_id, order_date, total_amount, status) VALUES (?, ?, ?, ?, "pending")',
        [$studentId, $parent['id'], $orderDate, $total]
    );
    $orderId = (int) db()->lastInsertId();

    foreach ($selected as $line) {
        $item = $line['item'];
        execute_query(
            'INSERT INTO order_items (order_id, item_id, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?)',
            [$orderId, $item['id'], $line['qty'], $item['price'], $line['line_total']]
        );
        execute_query('UPDATE items SET stock_quantity = stock_quantity - ? WHERE id = ?', [$line['qty'], $item['id']]);
        execute_query('INSERT INTO stock_logs (item_id, user_id, change_type, quantity, note) VALUES (?, ?, "out", ?, ?)', [$item['id'], $user['id'], $line['qty'], 'Order #' . $orderId]);
    }

    $newBalance = (float) $wallet['balance'] - $total;
    execute_query('UPDATE wallets SET balance = ? WHERE id = ?', [$newBalance, $wallet['id']]);
    execute_query(
        'INSERT INTO wallet_transactions (wallet_id, user_id, type, source, amount, balance_after, reference, note)
         VALUES (?, ?, "debit", "order", ?, ?, ?, "Pre-order placed")',
        [$wallet['id'], $user['id'], $total, $newBalance, 'ORDER-' . $orderId]
    );

    log_activity((int) $user['id'], 'create_order', 'Created order #' . $orderId);
    db()->commit();
    flash('success', 'Order placed successfully. Total: ' . money($total));
} catch (Throwable $exception) {
    db()->rollBack();
    flash('danger', $exception->getMessage());
}

redirect('/digital-tuckshop/pages/orders.php');
