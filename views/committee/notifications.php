<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container" style="max-width: 900px;">
    <a href="index.php?action=dashboard" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to dashboard</a>

    <h1>Notifications </h1>

    <?php if (empty($notifications)): ?>
        <p>No unread notifications.</p>
    <?php else: ?>
        <div>
            <?php foreach ($notifications as $n): ?>
                <div class="alert-error" style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:12px;">
                    <span>
                        <?= htmlspecialchars($n['message']) ?>
                        <a href="index.php?action=committee-request&id=<?= $n['request_id'] ?>" style="margin-left:8px;">View request</a>
                    </span>
                    <form method="POST" action="index.php?action=committee-notifications" style="margin:0;">
                        <input type="hidden" name="mark_notification_read" value="<?= $n['id'] ?>">
                        <button type="submit" class="link-secondary" style="background:none; border:none; cursor:pointer; padding:0; margin:0;">Dismiss</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
