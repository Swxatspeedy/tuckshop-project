<?php
$pageTitle = 'Reports';
require_once __DIR__ . '/../includes/auth.php';
require_roles(['super_admin', 'admin', 'cashier']);
require_once __DIR__ . '/../includes/header.php';

$dailySales = fetch_one('SELECT COALESCE(SUM(total_amount),0) AS total, COUNT(*) AS count_value FROM sales WHERE DATE(created_at) = CURDATE()');
$weeklySales = fetch_one('SELECT COALESCE(SUM(total_amount),0) AS total, COUNT(*) AS count_value FROM sales WHERE YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)');
$monthlySales = fetch_one('SELECT COALESCE(SUM(total_amount),0) AS total, COUNT(*) AS count_value FROM sales WHERE YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())');
$funding = fetch_all(
    'SELECT fr.*, pu.full_name AS parent_name, su.full_name AS student_name
     FROM funding_requests fr
     JOIN parents p ON p.id = fr.parent_id
     JOIN users pu ON pu.id = p.user_id
     JOIN students s ON s.id = fr.student_id
     JOIN users su ON su.id = s.user_id
     ORDER BY fr.created_at DESC LIMIT 20'
);
$popular = fetch_all(
    'SELECT i.name, SUM(lines.qty) AS quantity, SUM(lines.total) AS total
     FROM (
        SELECT item_id, quantity AS qty, line_total AS total FROM sale_items
        UNION ALL
        SELECT item_id, quantity AS qty, line_total AS total FROM order_items
     ) lines
     JOIN items i ON i.id = lines.item_id
     GROUP BY i.id, i.name
     ORDER BY quantity DESC LIMIT 10'
);
$transactions = fetch_all(
    'SELECT wt.*, su.full_name AS student_name
     FROM wallet_transactions wt
     JOIN wallets w ON w.id = wt.wallet_id
     JOIN students s ON s.id = w.student_id
     JOIN users su ON su.id = s.user_id
     ORDER BY wt.created_at DESC LIMIT 30'
);
$lowStock = fetch_all('SELECT * FROM items WHERE stock_quantity <= low_stock_level ORDER BY stock_quantity ASC');
?>

<section class="cards">
    <div class="card"><span>Daily Sales</span><strong><?= money((float) $dailySales['total']) ?></strong><span class="muted"><?= e((string) $dailySales['count_value']) ?> sales</span></div>
    <div class="card"><span>Weekly Sales</span><strong><?= money((float) $weeklySales['total']) ?></strong><span class="muted"><?= e((string) $weeklySales['count_value']) ?> sales</span></div>
    <div class="card"><span>Monthly Sales</span><strong><?= money((float) $monthlySales['total']) ?></strong><span class="muted"><?= e((string) $monthlySales['count_value']) ?> sales</span></div>
    <div class="card"><span>Low Stock</span><strong><?= count($lowStock) ?></strong><span class="muted">items need attention</span></div>
</section>

<section class="grid-two">
    <div class="panel">
        <h2>Most Purchased Items</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Item</th><th>Quantity</th><th>Total</th></tr></thead>
                <tbody>
                <?php foreach ($popular as $row): ?>
                    <tr><td><?= e($row['name']) ?></td><td><?= e((string) $row['quantity']) ?></td><td><?= money((float) $row['total']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="panel">
        <h2>Low Stock Items</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Item</th><th>Stock</th><th>Level</th></tr></thead>
                <tbody>
                <?php foreach ($lowStock as $item): ?>
                    <tr><td><?= e($item['name']) ?></td><td><?= e((string) $item['stock_quantity']) ?></td><td><?= e((string) $item['low_stock_level']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="panel">
    <h2>Wallet Transaction History</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Student</th><th>Type</th><th>Source</th><th>Amount</th><th>Balance After</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($transactions as $tx): ?>
                <tr>
                    <td><?= e($tx['student_name']) ?></td>
                    <td><?= e($tx['type']) ?></td>
                    <td><?= e($tx['source']) ?></td>
                    <td><?= money((float) $tx['amount']) ?></td>
                    <td><?= money((float) $tx['balance_after']) ?></td>
                    <td><?= e($tx['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2>Parent Funding History</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Parent</th><th>Student</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($funding as $row): ?>
                <tr>
                    <td><?= e($row['parent_name']) ?></td>
                    <td><?= e($row['student_name']) ?></td>
                    <td><?= money((float) $row['amount']) ?></td>
                    <td><span class="status <?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                    <td><?= e($row['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
