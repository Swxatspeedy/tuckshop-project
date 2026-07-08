<?php
$pageTitle = 'Orders';
require_once __DIR__ . '/../includes/auth.php';
require_roles(['super_admin', 'admin', 'parent', 'student', 'cashier']);
require_once __DIR__ . '/../includes/header.php';

$role = $user['role_name'];
$today = date('Y-m-d');
$availableItems = fetch_all(
    'SELECT items.*, item_categories.name AS category_name
     FROM items
     JOIN item_categories ON item_categories.id = items.category_id
     WHERE items.status = "available" AND items.stock_quantity > 0
     ORDER BY item_categories.name, items.name'
);

if ($role === 'parent') {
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
    $orders = $parent ? fetch_all(
        'SELECT o.*, su.full_name AS student_name, s.student_code
         FROM orders o
         JOIN students s ON s.id = o.student_id
         JOIN users su ON su.id = s.user_id
         WHERE o.parent_id = ?
         ORDER BY o.created_at DESC',
        [$parent['id']]
    ) : [];
} elseif ($role === 'student') {
    $student = student_for_user((int) $user['id']);
    $orders = $student ? fetch_all(
        'SELECT o.*, su.full_name AS student_name, s.student_code
         FROM orders o
         JOIN students s ON s.id = o.student_id
         JOIN users su ON su.id = s.user_id
         WHERE o.student_id = ?
         ORDER BY o.created_at DESC',
        [$student['id']]
    ) : [];
} else {
    $orders = fetch_all(
        'SELECT o.*, su.full_name AS student_name, s.student_code, s.class_name, s.card_id, pu.full_name AS parent_name
         FROM orders o
         JOIN students s ON s.id = o.student_id
         JOIN users su ON su.id = s.user_id
         JOIN parents p ON p.id = o.parent_id
         JOIN users pu ON pu.id = p.user_id
         ORDER BY o.created_at DESC'
    );
}
?>

<?php if ($role === 'parent'): ?>
    <section class="panel">
        <h2>Place Pre-Order</h2>
        <form class="form-grid" method="post" action="/digital-tuckshop/actions/create_order.php" data-order-form>
            <label>Child
                <select name="student_id" required>
                    <?php foreach ($children as $child): ?>
                        <option value="<?= e((string) $child['id']) ?>"><?= e($child['full_name']) ?> - Wallet <?= money((float) $child['balance']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Order Date <input type="date" name="order_date" value="<?= e($today) ?>" min="<?= e($today) ?>" required></label>
            <div class="full">
                <div class="item-grid">
                    <?php foreach ($availableItems as $item): ?>
                        <div class="item-row" data-item-row data-price="<?= e((string) $item['price']) ?>">
                            <strong><?= e($item['name']) ?></strong>
                            <p class="muted"><?= e($item['category_name']) ?> | <?= money((float) $item['price']) ?> | Stock <?= e((string) $item['stock_quantity']) ?></p>
                            <input type="number" name="qty[<?= e((string) $item['id']) ?>]" min="0" max="<?= e((string) $item['stock_quantity']) ?>" value="0">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="full total-line">Total: <span data-order-total>N0.00</span></div>
            <div class="full"><button class="primary" type="submit">Place Order</button></div>
        </form>
    </section>
<?php endif; ?>

<section class="panel">
    <h2><?= in_array($role, ['cashier', 'admin', 'super_admin'], true) ? 'All Orders' : 'Order History' ?></h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Order</th><th>Student</th><th>Date</th><th>Total</th><th>Status</th><th>Items</th><?php if (in_array($role, ['cashier', 'admin', 'super_admin'], true)): ?><th>Collection</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <?php
                $items = fetch_all(
                    'SELECT oi.*, i.name FROM order_items oi JOIN items i ON i.id = oi.item_id WHERE oi.order_id = ?',
                    [$order['id']]
                );
                ?>
                <tr>
                    <td>#<?= e((string) $order['id']) ?></td>
                    <td><?= e($order['student_name']) ?><br><span class="muted"><?= e($order['student_code']) ?></span></td>
                    <td><?= e($order['order_date']) ?></td>
                    <td><?= money((float) $order['total_amount']) ?></td>
                    <td><span class="status <?= e($order['status']) ?>"><?= e($order['status']) ?></span></td>
                    <td>
                        <?php foreach ($items as $line): ?>
                            <?= e($line['name']) ?> x <?= e((string) $line['quantity']) ?><br>
                        <?php endforeach; ?>
                    </td>
                    <?php if (in_array($role, ['cashier', 'admin', 'super_admin'], true)): ?>
                        <td>
                            <?php if ($order['status'] !== 'collected' && $order['status'] !== 'cancelled'): ?>
                                <form class="actions" method="post" action="/digital-tuckshop/actions/collect_order.php">
                                    <input type="hidden" name="order_id" value="<?= e((string) $order['id']) ?>">
                                    <input name="identifier" placeholder="Student ID, card ID, or PIN" required>
                                    <button class="btn primary" type="submit">Collect</button>
                                </form>
                            <?php else: ?>
                                <span class="muted"><?= e($order['collected_at'] ?? '') ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
