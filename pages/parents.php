<?php
$pageTitle = 'Parents';
require_once __DIR__ . '/../includes/auth.php';
require_roles(['super_admin', 'admin']);
require_once __DIR__ . '/../includes/header.php';

$parents = fetch_all(
    'SELECT p.*, u.full_name, u.email, u.phone, u.status,
            GROUP_CONCAT(su.full_name SEPARATOR ", ") AS children
     FROM parents p
     JOIN users u ON u.id = p.user_id
     LEFT JOIN parent_student ps ON ps.parent_id = p.id
     LEFT JOIN students s ON s.id = ps.student_id
     LEFT JOIN users su ON su.id = s.user_id
     GROUP BY p.id, u.full_name, u.email, u.phone, u.status
     ORDER BY u.full_name'
);
?>

<section class="panel">
    <h2>Register Parent</h2>
    <form class="form-grid" method="post" action="/digital-tuckshop/actions/save_parent.php">
        <label>Full Name <input name="full_name" required></label>
        <label>Email/Login <input type="email" name="email" required></label>
        <label>Phone <input name="phone"></label>
        <label>Address <input name="address"></label>
        <label>Password <input type="password" name="password" required minlength="6"></label>
        <div class="full"><button class="primary" type="submit">Register Parent</button></div>
    </form>
</section>

<section class="panel">
    <h2>Parent List</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Children</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($parents as $row): ?>
                <tr>
                    <td><?= e($row['full_name']) ?></td>
                    <td><?= e($row['email']) ?></td>
                    <td><?= e($row['phone']) ?></td>
                    <td><?= e($row['children'] ?: 'No linked student') ?></td>
                    <td><span class="status <?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
