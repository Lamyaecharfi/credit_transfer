<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 950px;">
    <h1>SME Accounts </h1>
    <p style="font-size: 14px; color: var(--color-text);">
        Registered SME accounts. To create a new SME account or assign courses, use <a href="index.php?action=admin-sme-assignments">SME Assignments</a>.
    </p>

    <?php if (empty($smeAccounts)): ?>
        <p>No SME accounts registered yet.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Assigned Courses</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($smeAccounts as $sme): ?>
                    <tr>
                        <td><?= htmlspecialchars($sme['first_name'] . ' ' . $sme['last_name']) ?></td>
                        <td><?= htmlspecialchars($sme['email']) ?></td>
                        <td><span class="status-badge status-<?= (int) $sme['assignment_count'] > 0 ? 'approved' : 'submitted' ?>"><?= (int) $sme['assignment_count'] ?></span></td>
                        <td>
                            <form method="POST" action="index.php?action=admin-sme-account-delete"
                                  onsubmit="return confirm('Delete the SME account for &quot;<?= htmlspecialchars(addslashes($sme['first_name'] . ' ' . $sme['last_name'])) ?>&quot;? This also removes their course assignments. This cannot be undone.');"
                                  style="display:inline;">
                                <input type="hidden" name="id" value="<?= $sme['id'] ?>">
                                <button type="submit" style="background:none; border:none; padding:0; color:#c0392b; cursor:pointer; font-size:14px; text-decoration:underline;">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
