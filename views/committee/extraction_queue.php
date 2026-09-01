<?php require __DIR__ . '/../layout/header.php'; ?>
<?php if (currentUser()['role'] === 'admin'): ?>
    <?php require __DIR__ . '/../admin/nav.php'; ?>
<?php endif; ?>

<div class="page-container" style="max-width: 1100px;">
    <a href="index.php?action=dashboard" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to dashboard</a>
    <h1>Extraction Review — Pending</h1>
    <p style="font-size: 13px; color: var(--color-text);">
        These requests were just submitted by students. They will not appear in
        <a href="index.php?action=committee-overview">Credit Transfer Committee — Overview</a> and no SME can see them
        until a committee member reviews the syllabus/grade extraction and clicks <strong>"Confirm &amp; Send"</strong>.
    </p>

    <?php if (empty($requests)): ?>
        <p style="font-size: 14px;">Nothing waiting for extraction review right now.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Target Programme</th>
                    <th>Submitted</th>
                    <th>Subjects extracted</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['first_name'] . ' ' . $r['last_name']) ?> (<?= htmlspecialchars($r['student_number']) ?>)</td>
                        <td><?= htmlspecialchars($r['target_program_name']) ?></td>
                        <td><?= htmlspecialchars($r['submitted_at']) ?></td>
                        <td><?= (int) $r['total_subjects'] ?></td>
                        <td>
                            <a href="index.php?action=committee-extraction-review&id=<?= $r['id'] ?>"
                               class="btn-primary" style="display:inline-block; width:auto; padding:8px 16px;">
                                Review Extraction
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
