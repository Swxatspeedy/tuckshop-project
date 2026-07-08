<?php
$navItems = [
    'dashboard.php' => ['Dashboard', ['super_admin', 'admin', 'parent', 'student', 'cashier']],
    'users.php' => ['Users', ['super_admin']],
    'students.php' => ['Students', ['super_admin', 'admin']],
    'parents.php' => ['Parents', ['super_admin', 'admin']],
    'wallet.php' => ['Wallet Funding', ['super_admin', 'admin', 'parent', 'student']],
    'items.php' => ['Tuckshop Items', ['super_admin', 'admin', 'parent', 'student', 'cashier']],
    'orders.php' => ['Orders', ['super_admin', 'admin', 'parent', 'student', 'cashier']],
    'sales.php' => ['Sales / POS', ['super_admin', 'admin', 'cashier']],
    'reports.php' => ['Reports', ['super_admin', 'admin', 'cashier']],
    'settings.php' => ['Settings', ['super_admin']],
];
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <a class="brand" href="/digital-tuckshop/pages/dashboard.php">
        <span class="brand-mark">DT</span>
        <span>Digital Tuckshop</span>
    </a>
    <nav>
        <?php foreach ($navItems as $file => $item): ?>
            <?php if (in_array($user['role_name'], $item[1], true)): ?>
                <a class="<?= $currentPage === $file ? 'active' : '' ?>" href="/digital-tuckshop/pages/<?= e($file) ?>">
                    <?= e($item[0]) ?>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <a class="logout" href="/digital-tuckshop/actions/logout.php">Logout</a>
</aside>
