<?php require __DIR__ . '/../layout/header.php'; ?>
<?php if (currentUser()['role'] === 'admin'): ?>
    <?php require __DIR__ . '/../admin/nav.php'; ?>
<?php endif; ?>

<div class="page-container" style="max-width: 950px;">
    <a href="index.php?action=dashboard" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to dashboard</a>
    <h1>Credit Transfer Committee — Overview </h1>
    <p style="color: var(--color-text); font-size: 14px;">Click a programme to see the list of students and their request status.</p>

    <table class="requests-table">
        <thead>
            <tr>
                <th>Programme</th>
                <th>Registered Students</th>
                <th>Status Done</th>
                <th>Subject Registration Done</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($programmeStats as $row): ?>
                <tr>
                    <td><a href="index.php?action=committee-programme&program_id=<?= $row['program_id'] ?>"><?= htmlspecialchars($row['program_name']) ?></a></td>
                    <td><?= (int) $row['registered_count'] ?></td>
                    <td><?= (int) $row['status_done_count'] ?> / <?= (int) $row['registered_count'] ?></td>
                    <td><?= (int) $row['subject_registration_done_count'] ?> / <?= (int) $row['registered_count'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
