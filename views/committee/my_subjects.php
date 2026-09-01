<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container" style="max-width: 1100px;">
    <a href="index.php?action=dashboard" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to dashboard</a>

    <h1><?= htmlspecialchars($pageTitle) ?> </h1>

    <?php if (empty($subjects)): ?>
        <p>Nothing here right now.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Programme</th>
                    <th>Subject</th>
                    <th>Equivalent Course</th>
                    <th>Proposed By</th>
                    <th>1st Signature</th>
                    <th>2nd Signature</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subjects as $subject): ?>
                    <?php $proposerLabel = ($subject['mapped_by_role'] ?? '') === 'committee' ? 'Committee' : 'SME'; ?>
                    <tr>
                        <td><?= htmlspecialchars($subject['first_name'] . ' ' . $subject['last_name']) ?><br><small><?= htmlspecialchars($subject['student_number']) ?></small></td>
                        <td><?= htmlspecialchars($subject['target_program_name']) ?></td>
                        <td><?= htmlspecialchars($subject['subject_code']) ?> — <?= htmlspecialchars($subject['subject_name']) ?></td>
                        <td>
                            <?php if (!empty($subject['equivalent_course_code']) || !empty($subject['equivalent_course_name'])): ?>
                                <?= htmlspecialchars(($subject['equivalent_course_code'] ?? '') . ' — ' . $subject['equivalent_course_name']) ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($subject['mapped_by_first_name'])): ?>
                                <?= htmlspecialchars($subject['mapped_by_first_name'] . ' ' . $subject['mapped_by_last_name']) ?> (<?= $proposerLabel ?>)
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= !empty($subject['first_committee_first_name']) ? htmlspecialchars($subject['first_committee_first_name'] . ' ' . $subject['first_committee_last_name']) : '—' ?></td>
                        <td><?= !empty($subject['second_committee_first_name']) ? htmlspecialchars($subject['second_committee_first_name'] . ' ' . $subject['second_committee_last_name']) : '—' ?></td>
                        <td>
                            <span class="status-badge status-<?= $subject['mapping_status'] === 'validated' ? 'approved' : ($subject['mapping_status'] === 'first_confirmed' ? 'committee_review' : 'submitted') ?>">
                                <?= htmlspecialchars(str_replace('_', ' ', $subject['mapping_status'])) ?>
                            </span>
                        </td>
                        <td><a href="index.php?action=committee-request&id=<?= $subject['request_id'] ?>">View request →</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
