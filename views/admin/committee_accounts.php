<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 900px;">
    <h1>Committee Accounts </h1>
    <p style="color: var(--color-text); font-size: 14px;">
        Every registered committee account, with the department(s) they're assigned to review.
    </p>

    <?php if (empty($committeeAccounts)): ?>
        <p>No committee accounts yet.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Department(s)</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($committeeAccounts as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></td>
                        <td><?= htmlspecialchars($c['email']) ?></td>
                        <td>
                            <?php if (!empty($c['department_names'])): ?>
                                <?= htmlspecialchars($c['department_names']) ?>
                            <?php else: ?>
                                <span style="color: var(--color-text);">Unassigned</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" action="index.php?action=admin-committee-account-delete"
                                  onsubmit="return confirm('Delete the committee account for &quot;<?= htmlspecialchars(addslashes($c['first_name'] . ' ' . $c['last_name'])) ?>&quot;? This also removes their department assignments. This cannot be undone.');"
                                  style="display:inline;">
                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <button type="submit" style="background:none; border:none; padding:0; color:#c0392b; cursor:pointer; font-size:14px; text-decoration:underline;">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <p style="margin-top:16px;"><a href="index.php?action=admin-committee-assignments" class="link-secondary" style="text-align:left;">Manage department assignments →</a></p>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
