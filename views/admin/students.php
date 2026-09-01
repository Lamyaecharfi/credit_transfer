<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 950px;">
    <h1>Students </h1>

    <?php if (empty($students)): ?>
        <p>No student accounts yet.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Student Number</th>
                    <th>Nationality</th>
                    <th>Requests</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></td>
                        <td><?= htmlspecialchars($s['email']) ?></td>
                        <td><?= htmlspecialchars($s['student_number'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($s['nationality'] ?? '—') ?></td>
                        <td>
                            <span class="status-badge status-<?= (int) $s['total_requests'] > 0 ? 'submitted' : 'rejected'; ?>">
                                <?= (int) $s['done_requests'] ?> / <?= (int) $s['total_requests'] ?> completed
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
