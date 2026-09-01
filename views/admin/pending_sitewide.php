<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 1100px;">
    <h1>Pending Sitewide</h1>
    <p style="font-size: 14px; color: var(--color-text);">
        Every subject, across all requests and programmes, still waiting for an SME to propose an equivalence.
    </p>

    <?php if (empty($subjects)): ?>
        <p>Nothing pending right now.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Programme</th>
                    <th>Subject</th>
                    <th>Credit Hours</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subjects as $subject): ?>
                    <tr>
                        <td><?= htmlspecialchars($subject['first_name'] . ' ' . $subject['last_name']) ?><br><small><?= htmlspecialchars($subject['student_number']) ?></small></td>
                        <td><?= htmlspecialchars($subject['target_program_name']) ?></td>
                        <td><?= htmlspecialchars($subject['subject_code']) ?> — <?= htmlspecialchars($subject['subject_name']) ?></td>
                        <td><?= (int) $subject['credit_hours'] ?></td>
                        <td><a href="index.php?action=committee-request&id=<?= $subject['request_id'] ?>">View request →</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
