<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container">
    <h1>Log In</h1>

    <?php if (!empty($_GET['registered']) && $_GET['registered'] === 'pending_email'): ?>
        <div class="alert-success">Account created! Please check your email and click the confirmation link before logging in.</div>
    <?php elseif (!empty($_GET['registered']) && $_GET['registered'] === 'success'): ?>
        <div class="alert-success">Account created successfully, you can now log in.</div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <!-- Not escaped: $error is always set by AuthController itself (never
             raw user input), and the "please verify your email" message
             includes a clickable <a> link to the resend-verification page. -->
        <div class="alert-error"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" action="index.php?action=login">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="btn-primary">Log In</button>
    </form>

    <a href="index.php?action=register" class="link-secondary">Don't have an account yet? Register</a>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
