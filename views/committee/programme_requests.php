<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container" style="max-width: 1050px;">
    <a href="index.php?action=committee-overview" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to overview</a>
    <h1><?= htmlspecialchars($program['name']) ?></h1>
    <p style="color: var(--color-text); font-size: 14px;"><?= htmlspecialchars($program['institution_name'] ?? '') ?></p>

    <?php if (empty($requests)): ?>
        <p>No students registered for this programme yet.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Status</th>
                    <th>Mapping Progress</th>
                    <th>Total Credit Transferred</th>
                    <th>Validated By</th>
                    <th>Remarks</th>
                    <th>Subject Registration</th>
                    <th>Submitted On</th>
                    <th>Processed On</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $req): ?>
                    <tr>
                        <td><a href="index.php?action=committee-request&id=<?= $req['id'] ?>"><?= htmlspecialchars($req['first_name'] . ' ' . $req['last_name']) ?></a><br><small><?= htmlspecialchars($req['student_number']) ?></small></td>
                        <td><span class="status-badge status-<?= $req['status'] === 'done' ? 'approved' : 'submitted' ?>"><?= htmlspecialchars(str_replace('_', ' ', $req['status'])) ?></span></td>
                        <td><span class="status-badge status-<?= (int) $req['mapped_subjects'] === (int) $req['total_subjects'] && (int) $req['total_subjects'] > 0 ? 'approved' : 'submitted' ?>"><?= (int) $req['mapped_subjects'] ?> / <?= (int) $req['total_subjects'] ?> mapped</span></td>
                        <td><?= (int) TransferSubject::getTotalTransferred($req['id']) ?></td>
                        <td><?= $req['validated_by_first_name'] ? htmlspecialchars($req['validated_by_first_name'] . ' ' . $req['validated_by_last_name']) : '—' ?></td>
                        <td><?= htmlspecialchars($req['remarks'] ?? '—') ?></td>
                        <td><span class="status-badge status-<?= $req['subject_registration_status'] === 'done' ? 'approved' : 'submitted' ?>"><?= htmlspecialchars($req['subject_registration_status']) ?></span></td>
                        <td><?= htmlspecialchars($req['submitted_at'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($req['validated_date'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
