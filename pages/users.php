<?php
$pageTitle = 'Users';
require_once __DIR__ . '/../includes/auth.php';
require_roles(['super_admin']);
require_once __DIR__ . '/../includes/header.php';
$roles = fetch_all('SELECT * FROM roles ORDER BY id');
$users = fetch_all('SELECT users.*, roles.label AS role_label FROM users JOIN roles ON roles.id = users.role_id ORDER BY users.created_at DESC');
?>

<section class="panel">
    <h2>Create User</h2>
    <form class="form-grid" method="post" action="/digital-tuckshop/actions/create_user.php">
        <label>Full Name <input name="full_name" required></label>
        <label>Email <input type="email" name="email" required></label>
        <label>Phone <input name="phone"></label>
        <label>Role
            <select name="role_id" required>
                <?php foreach ($roles as $role): ?>
                    <option value="<?= e((string) $role['id']) ?>"><?= e($role['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Password <input type="password" name="password" required minlength="6"></label>
        <div class="full"><button class="primary" type="submit">Create User</button></div>
    </form>
</section>

<section class="panel">
    <h2>All Users</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($users as $row): ?>
                <tr>
                    <td><?= e($row['full_name']) ?></td>
                    <td><?= e($row['email']) ?></td>
                    <td><?= e($row['role_label']) ?></td>
                    <td><span class="status <?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                    <td class="actions">
                        <?php if ((int) $row['id'] !== (int) $user['id']): ?>
                            <form class="inline-form" method="post" action="/digital-tuckshop/actions/toggle_user.php">
                                <input type="hidden" name="user_id" value="<?= e((string) $row['id']) ?>">
                                <button class="btn secondary" type="submit"><?= $row['status'] === 'active' ? 'Disable' : 'Enable' ?></button>
                            </form>
                            <form class="inline-form" method="post" action="/digital-tuckshop/actions/reset_password.php" data-confirm="Reset this user password to password?">
                                <input type="hidden" name="user_id" value="<?= e((string) $row['id']) ?>">
                                <button class="btn secondary" type="submit">Reset Password</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
