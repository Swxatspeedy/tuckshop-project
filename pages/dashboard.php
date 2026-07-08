<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';

$role = $user['role_name'];
$today = date('Y-m-d');

function metric_value(string $sql, array $params = []): string
{
    $row = fetch_one($sql, $params);
    return (string) ($row['value'] ?? 0);
}
?>

<?php if ($role === 'super_admin'): ?>
    <section class="cards">
        <div class="card"><span>Total Users</span><strong><?= e(metric_value('SELECT COUNT(*) AS value FROM users')) ?></strong></div>
        <div class="card"><span>Students</span><strong><?= e(metric_value('SELECT COUNT(*) AS value FROM students')) ?></strong></div>
        <div class="card"><span>Parents</span><strong><?= e(metric_value('SELECT COUNT(*) AS value FROM parents')) ?></strong></div>
        <div class="card"><span>Total Sales</span><strong><?= money((float) metric_value('SELECT COALESCE(SUM(total_amount),0) AS value FROM sales WHERE status = "paid"')) ?></strong></div>
    </section>
<?php elseif ($role === 'admin'): ?>
    <section class="cards">
        <div class="card"><span>Students</span><strong><?= e(metric_value('SELECT COUNT(*) AS value FROM students')) ?></strong></div>
        <div class="card"><span>Parents</span><strong><?= e(metric_value('SELECT COUNT(*) AS value FROM parents')) ?></strong></div>
        <div class="card"><span>Pending Funding</span><strong><?= e(metric_value('SELECT COUNT(*) AS value FROM funding_requests WHERE status = "pending"')) ?></strong></div>
        <div class="card"><span>Today Sales</span><strong><?= money((float) metric_value('SELECT COALESCE(SUM(total_amount),0) AS value FROM sales WHERE DATE(created_at) = ?', [$today])) ?></strong></div>
    </section>
<?php elseif ($role === 'parent'): ?>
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
    ?>
    <section class="cards">
        <div class="card"><span>Linked Children</span><strong><?= count($children) ?></strong></div>
        <div class="card"><span>Total Wallets</span><strong><?= money(array_sum(array_column($children, 'balance'))) ?></strong></div>
        <div class="card"><span>Recent Orders</span><strong><?= $parent ? e(metric_value('SELECT COUNT(*) AS value FROM orders WHERE parent_id = ?', [$parent['id']])) : '0' ?></strong></div>
        <a class="card" href="/digital-tuckshop/pages/orders.php"><span>Quick Action</span><strong>Order</strong></a>
    </section>
<?php elseif ($role === 'student'): ?>
    <?php
    $student = student_for_user((int) $user['id']);
    $wallet = $student ? fetch_one('SELECT * FROM wallets WHERE student_id = ?', [$student['id']]) : null;
    ?>
    <section class="cards">
        <div class="card"><span>Wallet Balance</span><strong><?= money((float) ($wallet['balance'] ?? 0)) ?></strong></div>
        <div class="card"><span>Today Orders</span><strong><?= $student ? e(metric_value('SELECT COUNT(*) AS value FROM orders WHERE student_id = ? AND order_date = ?', [$student['id'], $today])) : '0' ?></strong></div>
        <div class="card"><span>Past Orders</span><strong><?= $student ? e(metric_value('SELECT COUNT(*) AS value FROM orders WHERE student_id = ?', [$student['id']])) : '0' ?></strong></div>
    </section>
<?php else: ?>
    <section class="cards">
        <div class="card"><span>Today Orders</span><strong><?= e(metric_value('SELECT COUNT(*) AS value FROM orders WHERE order_date = ?', [$today])) ?></strong></div>
        <div class="card"><span>Today Sales</span><strong><?= money((float) metric_value('SELECT COALESCE(SUM(total_amount),0) AS value FROM sales WHERE DATE(created_at) = ?', [$today])) ?></strong></div>
        <div class="card"><span>Pending Collections</span><strong><?= e(metric_value('SELECT COUNT(*) AS value FROM orders WHERE order_date = ? AND status IN ("pending","prepared")', [$today])) ?></strong></div>
        <div class="card"><span>Low Stock</span><strong><?= e(metric_value('SELECT COUNT(*) AS value FROM items WHERE stock_quantity <= low_stock_level')) ?></strong></div>
    </section>
<?php endif; ?>

<section class="grid-two">
    <div class="panel">
        <h2>Low Stock Items</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Item</th><th>Stock</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach (fetch_all('SELECT * FROM items WHERE stock_quantity <= low_stock_level ORDER BY stock_quantity ASC LIMIT 8') as $item): ?>
                    <tr>
                        <td><?= e($item['name']) ?></td>
                        <td><?= e((string) $item['stock_quantity']) ?></td>
                        <td><span class="status <?= e($item['status']) ?>"><?= e($item['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="panel">
        <h2>Recent Activities</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>User</th><th>Action</th><th>Time</th></tr></thead>
                <tbody>
                <?php foreach (fetch_all('SELECT a.*, u.full_name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 8') as $activity): ?>
                    <tr>
                        <td><?= e($activity['full_name'] ?? 'System') ?></td>
                        <td><?= e($activity['action']) ?></td>
                        <td><?= e($activity['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
