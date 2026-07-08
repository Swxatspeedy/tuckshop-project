<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$pageTitle = $pageTitle ?? 'Digital Tuckshop';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> - Digital Tuckshop</title>
    <link rel="stylesheet" href="/digital-tuckshop/assets/css/style.css">
</head>
<body>
<div class="app-shell">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <main class="main-content">
        <header class="topbar">
            <div>
                <p class="eyebrow">Local School System</p>
                <h1><?= e($pageTitle) ?></h1>
            </div>
            <div class="topbar-user">
                <span><?= e($user['full_name']) ?></span>
                <small><?= e($user['role_label']) ?></small>
            </div>
        </header>
        <?php show_flash(); ?>
