<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container">
    <h1>Resend Confirmation Email</h1>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'error' ? 'error' : 'success' ?>"><?= htmlspecialchars($message['text']) ?></div>
    <?php endif; ?>

    <form method="POST" action="index.php?action=resend-verification">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>
        </div>
        <button type="submit" class="btn-primary">Send Confirmation Email</button>
    </form>

    <a href="index.php?action=login" class="link-secondary">Back to login</a>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
