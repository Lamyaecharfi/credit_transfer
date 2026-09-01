<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container">
    <?php if ($success): ?>
        <h1>Email Confirmed</h1>
        <div class="alert-success">Your email has been confirmed. You can now log in.</div>
        <a href="index.php?action=login" class="btn-primary" style="display:block; text-align:center; text-decoration:none; padding:12px;">Go to Login</a>
    <?php else: ?>
        <h1>Invalid or Expired Link</h1>
        <div class="alert-error">This confirmation link is invalid or has already been used.</div>
        <a href="index.php?action=resend-verification" class="link-secondary">Request a new confirmation email</a>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
