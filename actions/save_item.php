<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_roles(['super_admin', 'admin']);

$mode = $_POST['mode'] ?? '';

try {
    if ($mode === 'create') {
        $name = trim($_POST['name'] ?? '');
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $price = (float) ($_POST['price'] ?? 0);
        $stock = (int) ($_POST['stock_quantity'] ?? 0);
        $lowStock = (int) ($_POST['low_stock_level'] ?? 5);
        $status = $_POST['status'] === 'unavailable' ? 'unavailable' : 'available';

        if ($name === '' || $categoryId <= 0 || $price < 0 || $stock < 0 || $lowStock < 0) {
            throw new RuntimeException('Invalid item details.');
        }

        execute_query(
            'INSERT INTO items (category_id, name, price, stock_quantity, low_stock_level, status) VALUES (?, ?, ?, ?, ?, ?)',
            [$categoryId, $name, $price, $stock, $lowStock, $status]
        );
        $itemId = (int) db()->lastInsertId();
        execute_query('INSERT INTO stock_logs (item_id, user_id, change_type, quantity, note) VALUES (?, ?, "in", ?, "Opening stock")', [$itemId, $user['id'], $stock]);
        log_activity((int) $user['id'], 'create_item', 'Created item ' . $name);
        flash('success', 'Item added.');
    } elseif ($mode === 'quick_update') {
        $itemId = (int) ($_POST['item_id'] ?? 0);
        $stock = (int) ($_POST['stock_quantity'] ?? 0);
        $status = $_POST['status'] === 'unavailable' ? 'unavailable' : 'available';
        $item = fetch_one('SELECT * FROM items WHERE id = ?', [$itemId]);
        if (!$item || $stock < 0) {
            throw new RuntimeException('Invalid item update.');
        }

        $difference = $stock - (int) $item['stock_quantity'];
        execute_query('UPDATE items SET stock_quantity = ?, status = ? WHERE id = ?', [$stock, $status, $itemId]);
        if ($difference !== 0) {
            execute_query(
                'INSERT INTO stock_logs (item_id, user_id, change_type, quantity, note) VALUES (?, ?, "adjustment", ?, "Manual stock update")',
                [$itemId, $user['id'], $difference]
            );
        }
        log_activity((int) $user['id'], 'update_item', 'Updated item #' . $itemId);
        flash('success', 'Item updated.');
    }
} catch (Throwable $exception) {
    flash('danger', $exception->getMessage());
}

redirect('/digital-tuckshop/pages/items.php');
