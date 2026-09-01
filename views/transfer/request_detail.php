<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container" style="max-width: 1000px;">
    <a href="index.php?action=my-requests" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to my requests</a>

    <h1><?= htmlspecialchars($request['target_program_name']) ?></h1>
    <p style="font-size: 14px;">
        <span class="status-badge status-<?= $request['status'] === 'done' ? 'approved' : ($request['status'] === 'failed' ? 'rejected' : 'submitted') ?>">
            <?= htmlspecialchars(str_replace('_', ' ', $request['status'])) ?>
        </span>
        <?php if ($request['status'] === 'failed'): ?>
            — No equivalent course could be found for this request.
        <?php elseif ($request['status'] === 'done'): ?>
            — Fully reviewed by the committee.
        <?php else: ?>
            — Still being reviewed.
        <?php endif; ?>
    </p>

    <table class="requests-table">
        <tbody>
            <tr><td><strong>Previous Institution</strong></td><td><?= htmlspecialchars($request['source_institution_name']) ?></td>
                <td><strong>Previous Programme</strong></td><td><?= htmlspecialchars($request['source_programme_name']) ?></td></tr>
            <tr><td><strong>Academic Year</strong></td><td><?= htmlspecialchars($request['academic_year']) ?></td>
                <td><strong>Semester</strong></td><td><?= htmlspecialchars($request['semester'] ?? '—') ?></td></tr>
        </tbody>
    </table>

    <h3 style="font-size: 15px; margin-top: 24px;">Subjects</h3>
    <table class="requests-table">
        <thead>
            <tr>
                <th>Subject Code</th>
                <th>Subject Name</th>
                <th>Grade</th>
                <th>Credit Hours (Claimed)</th>
                <th>Equivalent Subject at UNITEN</th>
                <th>Credit Hours Transferred</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($subjects as $subject): ?>
                <tr>
                    <td><?= htmlspecialchars($subject['subject_code']) ?></td>
                    <td><?= htmlspecialchars($subject['subject_name']) ?></td>
                    <td><?= htmlspecialchars($subject['grade'] ?? '—') ?></td>
                    <td><?= (int) $subject['credit_hours'] ?></td>
                    <td>
                        <?php if ($subject['mapping_status'] === 'validated' && !empty($subject['equivalent_course_name'])): ?>
                            <?= htmlspecialchars(($subject['equivalent_course_code'] ?? '') . ' — ' . $subject['equivalent_course_name']) ?>
                        <?php elseif ($subject['mapping_status'] === 'no_equivalent_found'): ?>
                            <span style="color:#991b1b; font-weight:600;">No equivalent found</span>
                        <?php else: ?>
                            <span style="color: var(--color-text);">Still under review</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($subject['mapping_status'] === 'validated'): ?>
                            <?= (int) $subject['credit_hours_transferred'] ?>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>