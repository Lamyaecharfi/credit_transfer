<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container" style="max-width: 1100px;">
    <a href="index.php?action=dashboard" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to dashboard</a>
    <h1>Request History </h1>
    <p style="color: var(--color-text); font-size: 14px;">
        Every transfer request in your department's programme(s), regardless of status.
    </p>

    <?php if (empty($requests)): ?>
        <p>No requests yet.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Programme</th>
                    <th>Status</th>
                    <th>Subjects Mapped</th>
                    <th>Submitted On</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $req): ?>
                    <tr>
                        <td><?= htmlspecialchars($req['first_name'] . ' ' . $req['last_name']) ?><br><small><?= htmlspecialchars($req['student_number']) ?></small></td>
                        <td><?= htmlspecialchars($req['target_program_name']) ?></td>
                        <td><span class="status-badge status-<?= $req['status'] === 'done' ? 'approved' : 'submitted' ?>"><?= htmlspecialchars(str_replace('_', ' ', $req['status'])) ?></span></td>
                        <td><?= (int) $req['mapped_subjects'] ?> / <?= (int) $req['total_subjects'] ?></td>
                        <td><?= htmlspecialchars($req['submitted_at'] ?? '—') ?></td>
                        <td><a href="index.php?action=committee-request&id=<?= $req['id'] ?>">View →</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
