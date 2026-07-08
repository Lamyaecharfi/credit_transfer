<?php require __DIR__ . '/layout/header.php'; ?>

<div class="page-container" style="max-width: 700px;">
    <h1>Dashboard</h1>
    <p>Welcome, <strong><?= htmlspecialchars(currentUser()['name']) ?></strong>.</p>

    <?php if (currentUser()['role'] === 'student'): ?>
        <p>You are logged in as a <strong>student</strong>.</p>
        <p>
            <a href="index.php?action=request">Submit a new transfer request</a> ·
            <a href="index.php?action=my-requests">View my requests</a>
        </p>
    <?php elseif (currentUser()['role'] === 'admin'): ?>
        <p>You are logged in as an <strong>administrator</strong>.</p>
        <p>
            <a href="index.php?action=admin-institutions">Manage institutions</a> ·
            <a href="index.php?action=admin-programs">Manage programs</a> ·
            <a href="index.php?action=admin-courses">Manage courses</a>
        </p>
    <?php else: ?>
        <p>You are logged in as a <strong>committee member</strong>.</p>
        <p><em>Next step: review ambiguous requests flagged for committee decision.</em></p>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
