<?php
$pageTitle = 'Wallet Funding';
require_once __DIR__ . '/../includes/auth.php';
require_roles(['super_admin', 'admin', 'parent', 'student']);
require_once __DIR__ . '/../includes/header.php';

$role = $user['role_name'];
?>

<?php if ($role === 'parent'): ?>
    <?php
    $parent = parent_for_user((int) $user['id']);
    $children = $parent ? fetch_all(
        'SELECT s.*, u.full_name, w.balance
         FROM parent_student ps
         JOIN students s ON s.id = ps.student_id
         JOIN users u ON u.id = s.user_id
         JOIN wallets w ON w.student_id = s.id
         WHERE ps.parent_id = ?',
        [$parent['id']]
    ) : [];
    $requests = $parent ? fetch_all(
        'SELECT fr.*, u.full_name AS student_name
         FROM funding_requests fr
         JOIN students s ON s.id = fr.student_id
         JOIN users u ON u.id = s.user_id
         WHERE fr.parent_id = ?
         ORDER BY fr.created_at DESC',
        [$parent['id']]
    ) : [];
    $transactions = $parent ? fetch_all(
        'SELECT wt.*
         FROM wallet_transactions wt
         JOIN wallets w ON w.id = wt.wallet_id
         JOIN parent_student ps ON ps.student_id = w.student_id
         WHERE ps.parent_id = ?
         ORDER BY wt.created_at DESC',
        [$parent['id']]
    ) : [];
    ?>
    <section class="panel">
        <h2>Request Wallet Funding</h2>
        <form class="form-grid" method="post" action="/digital-tuckshop/actions/fund_wallet.php">
            <label>Child
                <select name="student_id" required>
                    <?php foreach ($children as $child): ?>
                        <option value="<?= e((string) $child['id']) ?>"><?= e($child['full_name']) ?> - <?= money((float) $child['balance']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Amount <input type="number" name="amount" min="1" step="0.01" required></label>
            <label class="full">Note <textarea name="note" placeholder="Example: Cash paid to bursar"></textarea></label>
            <div class="full"><button class="primary" type="submit">Submit Funding Request</button></div>
        </form>
    </section>

    <section class="panel">
        <h2>Spending Limits</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Child</th><th>Wallet</th><th>Current Limit</th><th>Update</th></tr></thead>
                <tbody>
                <?php foreach ($children as $child): ?>
                    <tr>
                        <td><?= e($child['full_name']) ?></td>
                        <td><?= money((float) $child['balance']) ?></td>
                        <td><?= $child['spending_limit'] === null ? 'No limit' : money((float) $child['spending_limit']) ?></td>
                        <td>
                            <form class="actions" method="post" action="/digital-tuckshop/actions/set_spending_limit.php">
                                <input type="hidden" name="student_id" value="<?= e((string) $child['id']) ?>">
                                <input type="number" name="spending_limit" min="0" step="0.01" placeholder="Limit amount">
                                <button class="btn secondary" type="submit">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php elseif ($role === 'student'): ?>
    <?php
    $student = student_for_user((int) $user['id']);
    $wallet = $student ? fetch_one('SELECT * FROM wallets WHERE student_id = ?', [$student['id']]) : null;
    $transactions = $wallet ? fetch_all('SELECT * FROM wallet_transactions WHERE wallet_id = ? ORDER BY created_at DESC', [$wallet['id']]) : [];
    ?>
    <section class="cards">
        <div class="card"><span>Wallet Balance</span><strong><?= money((float) ($wallet['balance'] ?? 0)) ?></strong></div>
        <div class="card"><span>Spending Limit</span><strong><?= $student && $student['spending_limit'] !== null ? money((float) $student['spending_limit']) : 'None' ?></strong></div>
    </section>
<?php else: ?>
    <?php
    $requests = fetch_all(
        'SELECT fr.*, pu.full_name AS parent_name, su.full_name AS student_name, s.student_code
         FROM funding_requests fr
         JOIN parents p ON p.id = fr.parent_id
         JOIN users pu ON pu.id = p.user_id
         JOIN students s ON s.id = fr.student_id
         JOIN users su ON su.id = s.user_id
         ORDER BY fr.created_at DESC'
    );
    ?>
    <section class="panel">
        <h2>Funding Requests</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Parent</th><th>Student</th><th>Amount</th><th>Status</th><th>Note</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($requests as $request): ?>
                    <tr>
                        <td><?= e($request['parent_name']) ?></td>
                        <td><?= e($request['student_name']) ?> <span class="muted"><?= e($request['student_code']) ?></span></td>
                        <td><?= money((float) $request['amount']) ?></td>
                        <td><span class="status <?= e($request['status']) ?>"><?= e($request['status']) ?></span></td>
                        <td><?= e($request['note']) ?></td>
                        <td>
                            <?php if ($request['status'] === 'pending'): ?>
                                <form class="actions" method="post" action="/digital-tuckshop/actions/approve_funding.php">
                                    <input type="hidden" name="request_id" value="<?= e((string) $request['id']) ?>">
                                    <button class="btn primary" name="decision" value="approved" type="submit">Approve</button>
                                    <button class="btn danger" name="decision" value="rejected" type="submit">Reject</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php if ($role !== 'admin' && $role !== 'super_admin'): ?>
    <section class="panel">
        <h2>Wallet Transactions</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Type</th><th>Source</th><th>Amount</th><th>Balance After</th><th>Note</th><th>Date</th></tr></thead>
                <tbody>
                <?php foreach (($transactions ?? []) as $tx): ?>
                    <tr>
                        <td><?= e($tx['type']) ?></td>
                        <td><?= e($tx['source']) ?></td>
                        <td><?= money((float) $tx['amount']) ?></td>
                        <td><?= money((float) $tx['balance_after']) ?></td>
                        <td><?= e($tx['note']) ?></td>
                        <td><?= e($tx['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
