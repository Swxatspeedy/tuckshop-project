<?php
require_once __DIR__ . '/../includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    log_activity((int) $_SESSION['user_id'], 'logout', 'User logged out');
}

$_SESSION = [];
session_destroy();
redirect('/digital-tuckshop/index.php');
