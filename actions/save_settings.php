<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_roles(['super_admin']);

$settings = [
    'school_name' => trim($_POST['school_name'] ?? ''),
    'currency_label' => trim($_POST['currency_label'] ?? ''),
];

foreach ($settings as $key => $value) {
    execute_query(
        'INSERT INTO school_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
        [$key, $value]
    );
}

log_activity((int) $user['id'], 'save_settings', 'Updated school settings');
flash('success', 'Settings saved.');
redirect('/digital-tuckshop/pages/settings.php');
