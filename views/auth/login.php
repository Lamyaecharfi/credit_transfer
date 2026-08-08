<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container">
    <h1>Log In</h1>

    <?php if (!empty($_GET['registered']) && $_GET['registered'] === 'success'): ?>
        <div class="alert-success">Account created successfully, you can now log in.</div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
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
    <a href="index.php?action=register-sme" class="link-secondary">Registering as an SME? Click here</a>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
