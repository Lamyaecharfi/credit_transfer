<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container" style="max-width: 1050px;">
    <a href="index.php?action=sme-dashboard" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to pending requests</a>

    <h1>SME History — Fully Mapped Requests </h1>
    <p style="color: var(--color-text); font-size: 14px;">Every subject in these requests already has a proposed mapping. Shown here for reference only.</p>

    <?php if (empty($requests)): ?>
        <p>No fully mapped requests yet.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Target Programme</th>
                    <th>Mapping Progress</th>
                    <th>Status</th>
                    <th>Submitted On</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $req): ?>
                    <tr>
                        <td><a href="index.php?action=sme-request&id=<?= $req['id'] ?>"><?= htmlspecialchars($req['first_name'] . ' ' . $req['last_name']) ?></a><br><small><?= htmlspecialchars($req['student_number']) ?></small></td>
                        <td><?= htmlspecialchars($req['target_program_name']) ?></td>
                        <td><span class="status-badge status-approved"><?= (int) $req['mapped_subjects'] ?> / <?= (int) $req['total_subjects'] ?> mapped</span></td>
                        <td><span class="status-badge status-<?= $req['status'] === 'done' ? 'approved' : 'submitted' ?>"><?= htmlspecialchars(str_replace('_', ' ', $req['status'])) ?></span></td>
                        <td><?= htmlspecialchars($req['submitted_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
