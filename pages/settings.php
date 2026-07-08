<?php
$pageTitle = 'Settings';
require_once __DIR__ . '/../includes/auth.php';
require_roles(['super_admin']);
require_once __DIR__ . '/../includes/header.php';

$settings = [];
foreach (fetch_all('SELECT * FROM school_settings') as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>

<section class="panel">
    <h2>School Settings</h2>
    <form class="form-grid" method="post" action="/digital-tuckshop/actions/save_settings.php">
        <label>School Name <input name="school_name" value="<?= e($settings['school_name'] ?? '') ?>" required></label>
        <label>Currency Label <input name="currency_label" value="<?= e($settings['currency_label'] ?? 'Naira') ?>" required></label>
        <div class="full"><button class="primary" type="submit">Save Settings</button></div>
    </form>
</section>

<section class="panel">
    <h2>Backup / Export</h2>
    <p class="muted">For a fresh installation, import the SQL file below in phpMyAdmin. For a live backup, use phpMyAdmin Export or run mysqldump on the school server.</p>
    <a class="btn secondary" href="/digital-tuckshop/database/tuckshop.sql" download>Download Setup SQL</a>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
