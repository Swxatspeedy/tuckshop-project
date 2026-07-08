<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('/digital-tuckshop/pages/dashboard.php');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Digital Tuckshop</title>
    <link rel="stylesheet" href="/digital-tuckshop/assets/css/style.css">
</head>
<body class="login-page">
<main class="login-card">
    <div class="login-heading">
        <span class="brand-mark">DT</span>
        <div>
            <p class="eyebrow">School Local Network</p>
            <h1>Digital Tuckshop</h1>
        </div>
    </div>

    <?php show_flash(); ?>

    <form method="post" action="/digital-tuckshop/actions/login.php" class="form-grid">
        <label>
            Email
            <input type="email" name="email" required placeholder="superadmin@school.test">
        </label>
        <label>
            Password
            <input type="password" name="password" required placeholder="password">
        </label>
        <button class="btn primary" type="submit">Login</button>
    </form>

    <div class="seed-box">
        <strong>Seed password:</strong> password<br>
        superadmin@school.test, admin@school.test, parent@school.test, student@school.test, cashier@school.test
    </div>
</main>
</body>
</html>
