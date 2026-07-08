<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_roles(['super_admin', 'admin', 'cashier']);

$studentId = (int) ($_POST['student_id'] ?? 0);
$quantities = $_POST['qty'] ?? [];

try {
    db()->beginTransaction();
    $student = fetch_one('SELECT * FROM students WHERE id = ?', [$studentId]);
    $wallet = fetch_one('SELECT * FROM wallets WHERE student_id = ? FOR UPDATE', [$studentId]);
    if (!$student || !$wallet) {
        throw new RuntimeException('Student wallet was not found.');
    }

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
        throw new RuntimeException('Sale total is above the student spending limit.');
    }

    execute_query('INSERT INTO sales (student_id, cashier_id, total_amount, status) VALUES (?, ?, ?, "paid")', [$studentId, $user['id'], $total]);
    $saleId = (int) db()->lastInsertId();

    foreach ($selected as $line) {
        $item = $line['item'];
        execute_query(
            'INSERT INTO sale_items (sale_id, item_id, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?)',
            [$saleId, $item['id'], $line['qty'], $item['price'], $line['line_total']]
        );
        execute_query('UPDATE items SET stock_quantity = stock_quantity - ? WHERE id = ?', [$line['qty'], $item['id']]);
        execute_query('INSERT INTO stock_logs (item_id, user_id, change_type, quantity, note) VALUES (?, ?, "out", ?, ?)', [$item['id'], $user['id'], $line['qty'], 'Sale #' . $saleId]);
    }

    $newBalance = (float) $wallet['balance'] - $total;
    execute_query('UPDATE wallets SET balance = ? WHERE id = ?', [$newBalance, $wallet['id']]);
    execute_query(
        'INSERT INTO wallet_transactions (wallet_id, user_id, type, source, amount, balance_after, reference, note)
         VALUES (?, ?, "debit", "sale", ?, ?, ?, "Direct tuckshop sale")',
        [$wallet['id'], $user['id'], $total, $newBalance, 'SALE-' . $saleId]
    );

    log_activity((int) $user['id'], 'create_sale', 'Created sale #' . $saleId);
    db()->commit();
    flash('success', 'Sale completed.');
    redirect('/digital-tuckshop/pages/sales.php?receipt_id=' . $saleId);
} catch (Throwable $exception) {
    db()->rollBack();
    flash('danger', $exception->getMessage());
    redirect('/digital-tuckshop/pages/sales.php?student_id=' . $studentId);
}
