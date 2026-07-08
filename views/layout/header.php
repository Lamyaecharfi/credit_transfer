<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Credit Transfer Platform</title>
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body>
    <div class="navbar">
        <strong>Credit Transfer</strong>
        <div>
            <?php if (isLoggedIn()): ?>
                <span><?= htmlspecialchars(currentUser()['name']) ?> (<?= htmlspecialchars(currentUser()['role']) ?>)</span>
                <a href="index.php?action=dashboard">Dashboard</a>
                <a href="index.php?action=logout">Logout</a>
            <?php else: ?>
                <a href="index.php?action=login">Login</a>
                <a href="index.php?action=register">Register</a>
            <?php endif; ?>
        </div>
    </div>
