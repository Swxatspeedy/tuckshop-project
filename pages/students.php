<?php
$pageTitle = 'Students';
require_once __DIR__ . '/../includes/auth.php';
require_roles(['super_admin', 'admin']);
require_once __DIR__ . '/../includes/header.php';

$parents = fetch_all('SELECT p.id, u.full_name FROM parents p JOIN users u ON u.id = p.user_id ORDER BY u.full_name');
$students = fetch_all(
    'SELECT s.*, u.full_name, u.email, u.status, w.balance,
            GROUP_CONCAT(pu.full_name SEPARATOR ", ") AS parent_names
     FROM students s
     JOIN users u ON u.id = s.user_id
     JOIN wallets w ON w.student_id = s.id
     LEFT JOIN parent_student ps ON ps.student_id = s.id
     LEFT JOIN parents p ON p.id = ps.parent_id
     LEFT JOIN users pu ON pu.id = p.user_id
     GROUP BY s.id, u.full_name, u.email, u.status, w.balance
     ORDER BY s.created_at DESC'
);
?>

<section class="panel">
    <h2>Register Student</h2>
    <form class="form-grid" method="post" action="/digital-tuckshop/actions/save_student.php">
        <label>Full Name <input name="full_name" required></label>
        <label>Email/Login <input type="email" name="email" required></label>
        <label>Student ID <input name="student_code" required placeholder="STD-002"></label>
        <label>Class <input name="class_name" required placeholder="JSS 1A"></label>
        <label>Card or QR ID <input name="card_id" placeholder="CARD-002"></label>
        <label>Student PIN <input name="pin" placeholder="Optional collection PIN"></label>
        <label>Spending Limit <input type="number" step="0.01" min="0" name="spending_limit"></label>
        <label>Parent
            <select name="parent_id">
                <option value="">No parent yet</option>
                <?php foreach ($parents as $parent): ?>
                    <option value="<?= e((string) $parent['id']) ?>"><?= e($parent['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Password <input type="password" name="password" required minlength="6"></label>
        <div class="full"><button class="primary" type="submit">Register Student</button></div>
    </form>
</section>

<section class="panel">
    <h2>Student List</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Student ID</th><th>Class</th><th>Parent</th><th>Wallet</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($students as $row): ?>
                <tr>
                    <td><?= e($row['full_name']) ?><br><span class="muted"><?= e($row['email']) ?></span></td>
                    <td><?= e($row['student_code']) ?></td>
                    <td><?= e($row['class_name']) ?></td>
                    <td><?= e($row['parent_names'] ?: 'Not linked') ?></td>
                    <td><?= money((float) $row['balance']) ?></td>
                    <td><span class="status <?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
