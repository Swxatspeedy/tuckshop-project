<?php
$pageTitle = 'Sales / POS';
require_once __DIR__ . '/../includes/auth.php';
require_roles(['super_admin', 'admin', 'cashier']);
require_once __DIR__ . '/../includes/header.php';

$q = trim($_GET['q'] ?? '');
$students = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $students = fetch_all(
        'SELECT s.*, u.full_name, w.balance
         FROM students s
         JOIN users u ON u.id = s.user_id
         JOIN wallets w ON w.student_id = s.id
         WHERE u.full_name LIKE ? OR s.student_code LIKE ? OR s.class_name LIKE ? OR s.card_id LIKE ?
         ORDER BY u.full_name LIMIT 20',
        [$like, $like, $like, $like]
    );
}

$selectedStudent = null;
if (!empty($_GET['student_id'])) {
    $selectedStudent = fetch_one(
        'SELECT s.*, u.full_name, w.balance
         FROM students s
         JOIN users u ON u.id = s.user_id
         JOIN wallets w ON w.student_id = s.id
         WHERE s.id = ?',
        [(int) $_GET['student_id']]
    );
}

$items = fetch_all('SELECT * FROM items WHERE status = "available" AND stock_quantity > 0 ORDER BY name');
$todaySales = fetch_all(
    'SELECT sales.*, u.full_name AS student_name
     FROM sales
     JOIN students s ON s.id = sales.student_id
     JOIN users u ON u.id = s.user_id
     WHERE DATE(sales.created_at) = CURDATE()
     ORDER BY sales.created_at DESC'
);
?>

<section class="panel">
    <h2>Find Student</h2>
    <form class="form-grid" method="get" action="/digital-tuckshop/pages/sales.php">
        <label class="full">Search by name, student ID, class, or card ID
            <input name="q" value="<?= e($q) ?>" placeholder="STD-001 or JSS 1A">
        </label>
        <div class="full"><button class="primary" type="submit">Search</button></div>
    </form>
    <?php if ($q !== ''): ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Name</th><th>Student ID</th><th>Class</th><th>Wallet</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <td><?= e($student['full_name']) ?></td>
                        <td><?= e($student['student_code']) ?></td>
                        <td><?= e($student['class_name']) ?></td>
                        <td><?= money((float) $student['balance']) ?></td>
                        <td><a class="btn secondary" href="/digital-tuckshop/pages/sales.php?student_id=<?= e((string) $student['id']) ?>">Select</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if ($selectedStudent): ?>
    <section class="panel">
        <h2>Direct Sale for <?= e($selectedStudent['full_name']) ?></h2>
        <p class="muted">Wallet balance: <?= money((float) $selectedStudent['balance']) ?></p>
        <form class="form-grid" method="post" action="/digital-tuckshop/actions/create_sale.php" data-order-form>
            <input type="hidden" name="student_id" value="<?= e((string) $selectedStudent['id']) ?>">
            <div class="full">
                <div class="item-grid">
                    <?php foreach ($items as $item): ?>
                        <div class="item-row" data-item-row data-price="<?= e((string) $item['price']) ?>">
                            <strong><?= e($item['name']) ?></strong>
                            <p class="muted"><?= money((float) $item['price']) ?> | Stock <?= e((string) $item['stock_quantity']) ?></p>
                            <input type="number" name="qty[<?= e((string) $item['id']) ?>]" min="0" max="<?= e((string) $item['stock_quantity']) ?>" value="0">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="full total-line">Total: <span data-order-total>N0.00</span></div>
            <div class="full"><button class="primary" type="submit">Complete Sale</button></div>
        </form>
    </section>
<?php endif; ?>

<?php if (!empty($_GET['receipt_id'])): ?>
    <?php
    $receipt = fetch_one(
        'SELECT sales.*, u.full_name AS student_name, s.student_code
         FROM sales
         JOIN students s ON s.id = sales.student_id
         JOIN users u ON u.id = s.user_id
         WHERE sales.id = ?',
        [(int) $_GET['receipt_id']]
    );
    $receiptItems = $receipt ? fetch_all('SELECT si.*, i.name FROM sale_items si JOIN items i ON i.id = si.item_id WHERE si.sale_id = ?', [$receipt['id']]) : [];
    ?>
    <?php if ($receipt): ?>
        <section class="panel">
            <h2>Receipt #<?= e((string) $receipt['id']) ?></h2>
            <p><?= e($receipt['student_name']) ?> (<?= e($receipt['student_code']) ?>) - <?= money((float) $receipt['total_amount']) ?></p>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($receiptItems as $line): ?>
                        <tr><td><?= e($line['name']) ?></td><td><?= e((string) $line['quantity']) ?></td><td><?= money((float) $line['unit_price']) ?></td><td><?= money((float) $line['line_total']) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>

<section class="panel">
    <h2>Today Sales</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Receipt</th><th>Student</th><th>Total</th><th>Time</th></tr></thead>
            <tbody>
            <?php foreach ($todaySales as $sale): ?>
                <tr>
                    <td>#<?= e((string) $sale['id']) ?></td>
                    <td><?= e($sale['student_name']) ?></td>
                    <td><?= money((float) $sale['total_amount']) ?></td>
                    <td><?= e($sale['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
