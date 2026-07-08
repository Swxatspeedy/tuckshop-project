<?php
$pageTitle = 'Tuckshop Items';
require_once __DIR__ . '/../includes/auth.php';
require_roles(['super_admin', 'admin', 'parent', 'student', 'cashier']);
require_once __DIR__ . '/../includes/header.php';

$canManage = in_array($user['role_name'], ['super_admin', 'admin'], true);
$categories = fetch_all('SELECT * FROM item_categories ORDER BY name');
$items = fetch_all(
    'SELECT items.*, item_categories.name AS category_name
     FROM items
     JOIN item_categories ON item_categories.id = items.category_id
     ORDER BY items.name'
);
?>

<?php if ($canManage): ?>
    <section class="panel">
        <h2>Add Item</h2>
        <form class="form-grid" method="post" action="/digital-tuckshop/actions/save_item.php">
            <input type="hidden" name="mode" value="create">
            <label>Item Name <input name="name" required></label>
            <label>Category
                <select name="category_id" required>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e((string) $category['id']) ?>"><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Price <input type="number" name="price" min="0" step="0.01" required></label>
            <label>Stock Quantity <input type="number" name="stock_quantity" min="0" required></label>
            <label>Low Stock Level <input type="number" name="low_stock_level" min="0" value="5" required></label>
            <label>Status
                <select name="status">
                    <option value="available">Available</option>
                    <option value="unavailable">Unavailable</option>
                </select>
            </label>
            <div class="full"><button class="primary" type="submit">Save Item</button></div>
        </form>
    </section>
<?php endif; ?>

<section class="panel">
    <h2>Available Items</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Item</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><?php if ($canManage): ?><th>Update</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= e($item['name']) ?></td>
                    <td><?= e($item['category_name']) ?></td>
                    <td><?= money((float) $item['price']) ?></td>
                    <td>
                        <?= e((string) $item['stock_quantity']) ?>
                        <?php if ((int) $item['stock_quantity'] <= (int) $item['low_stock_level']): ?>
                            <span class="status pending">low</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="status <?= e($item['status']) ?>"><?= e($item['status']) ?></span></td>
                    <?php if ($canManage): ?>
                        <td>
                            <form class="actions" method="post" action="/digital-tuckshop/actions/save_item.php">
                                <input type="hidden" name="mode" value="quick_update">
                                <input type="hidden" name="item_id" value="<?= e((string) $item['id']) ?>">
                                <input type="number" name="stock_quantity" value="<?= e((string) $item['stock_quantity']) ?>" min="0" style="max-width: 110px">
                                <select name="status" style="max-width: 150px">
                                    <option value="available" <?= $item['status'] === 'available' ? 'selected' : '' ?>>Available</option>
                                    <option value="unavailable" <?= $item['status'] === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
                                </select>
                                <button class="btn secondary" type="submit">Save</button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
