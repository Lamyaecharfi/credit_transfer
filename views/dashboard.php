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
            <a href="index.php?action=admin-courses">Manage courses</a> ·
            <a href="index.php?action=committee-overview">Credit Transfer Committee</a>
        </p>
    <?php elseif (currentUser()['role'] === 'committee'): ?>
        <p>You are logged in as a <strong>committee member</strong>.</p>
        <p>
            <a href="index.php?action=committee-overview">Credit Transfer Committee</a>
        </p>
    <?php elseif (currentUser()['role'] === 'sme'): ?>
        <p>You are logged in as a <strong>Subject Matter Expert (SME)</strong>.</p>
        <p>
            <a href="index.php?action=sme-dashboard">Propose subject mappings</a>
        </p>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
