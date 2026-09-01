<?php require __DIR__ . '/../layout/header.php'; ?>
<?php $onlyValidated = ($_GET['status'] ?? '') === 'validated'; ?>

<div class="page-container" style="max-width: 1050px;">
    <a href="index.php?action=sme-my-mappings<?= $onlyValidated ? '&status=validated' : '' ?>" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to programmes</a>

    <h1><?= htmlspecialchars($programName) ?> </h1>
    <p style="color: var(--color-text); font-size: 14px;">
        <?= $onlyValidated ? 'Subjects you mapped in this programme that have been fully validated by a committee.' : 'Every subject you have proposed a mapping for in this programme.' ?>
    </p>

    <?php if (empty($subjects)): ?>
        <p>Nothing here yet.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Subject</th>
                    <th>Your Proposed Course</th>
                    <th>Credit Hours</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subjects as $subject): ?>
                    <tr>
                        <td><?= htmlspecialchars($subject['first_name'] . ' ' . $subject['last_name']) ?><br><small><?= htmlspecialchars($subject['student_number']) ?></small></td>
                        <td><?= htmlspecialchars($subject['subject_code']) ?> — <?= htmlspecialchars($subject['subject_name']) ?></td>
                        <td>
                            <?php if (!empty($subject['equivalent_course_code']) || !empty($subject['equivalent_course_name'])): ?>
                                <?= htmlspecialchars(($subject['equivalent_course_code'] ?? '') . ' — ' . $subject['equivalent_course_name']) ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars((string) ($subject['credit_hours_transferred'] ?? '—')) ?></td>
                        <td>
                            <span class="status-badge status-<?= $subject['mapping_status'] === 'validated' ? 'approved' : ($subject['mapping_status'] === 'first_confirmed' ? 'committee_review' : 'submitted') ?>">
                                <?= htmlspecialchars(str_replace('_', ' ', $subject['mapping_status'])) ?>
                            </span>
                        </td>
                        <td><a href="index.php?action=sme-request&id=<?= $subject['request_id'] ?>">View request →</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
