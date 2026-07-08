<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_roles(['super_admin', 'admin']);

$requestId = (int) ($_POST['request_id'] ?? 0);
$decision = $_POST['decision'] ?? '';

if (!in_array($decision, ['approved', 'rejected'], true)) {
    flash('danger', 'Invalid funding decision.');
    redirect('/digital-tuckshop/pages/wallet.php');
}

try {
    db()->beginTransaction();
    $request = fetch_one('SELECT * FROM funding_requests WHERE id = ? FOR UPDATE', [$requestId]);
    if (!$request || $request['status'] !== 'pending') {
        throw new RuntimeException('Funding request has already been processed.');
    }

    execute_query(
        'UPDATE funding_requests SET status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?',
        [$decision, $user['id'], $requestId]
    );

    if ($decision === 'approved') {
        $wallet = fetch_one('SELECT * FROM wallets WHERE student_id = ? FOR UPDATE', [$request['student_id']]);
        $newBalance = (float) $wallet['balance'] + (float) $request['amount'];
        execute_query('UPDATE wallets SET balance = ? WHERE id = ?', [$newBalance, $wallet['id']]);
        execute_query(
            'INSERT INTO wallet_transactions (wallet_id, user_id, type, source, amount, balance_after, reference, note)
             VALUES (?, ?, "credit", "funding", ?, ?, ?, ?)',
            [$wallet['id'], $user['id'], $request['amount'], $newBalance, 'FUND-' . $requestId, 'Funding request approved']
        );
    }

    log_activity((int) $user['id'], 'review_funding', $decision . ' request #' . $requestId);
    db()->commit();
    flash('success', 'Funding request ' . $decision . '.');
} catch (Throwable $exception) {
    db()->rollBack();
    flash('danger', $exception->getMessage());
}

redirect('/digital-tuckshop/pages/wallet.php');
