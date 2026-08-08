<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container" style="max-width: 1100px;">
    <a href="index.php?action=sme-dashboard" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to all requests</a>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <h1><?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?></h1>

    <!-- Student & previous institution info -->
    <table class="requests-table">
        <tbody>
            <tr><td><strong>Student ID</strong></td><td><?= htmlspecialchars($request['student_number']) ?></td>
                <td><strong>Target Programme</strong></td><td><?= htmlspecialchars($request['target_program_name']) ?></td></tr>
            <tr><td><strong>Previous Institution</strong></td><td><?= htmlspecialchars($request['source_institution_name']) ?></td>
                <td><strong>Previous Programme</strong></td><td><?= htmlspecialchars($request['source_programme_name']) ?></td></tr>
        </tbody>
    </table>

    <!-- Reference panel: the SME's own courses, with syllabus available to compare -->
    <h3 style="font-size: 15px; margin-top: 24px;">Your Courses (click to view syllabus for comparison)</h3>
    <?php if (empty($myCourses)): ?>
        <p style="font-size:14px;">You have no assigned courses yet.</p>
    <?php else: ?>
        <p style="font-size: 14px;">
            <?php foreach ($myCourses as $c): ?>
                <a href="#" onclick="showSyllabusContent('<?= htmlspecialchars(($c['course_code'] ?? '') . ' — ' . $c['name'], ENT_QUOTES) ?>', this); return false;"
                   data-content="<?= htmlspecialchars($c['syllabus'] ?? 'No syllabus text available for this course.', ENT_QUOTES) ?>"
                   class="status-badge status-approved" style="margin-right:6px; text-decoration:none; display:inline-block;">
                    <?= htmlspecialchars(($c['course_code'] ?? '') . ' — ' . $c['name']) ?>
                </a>
            <?php endforeach; ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="index.php?action=sme-request&id=<?= $request['id'] ?>">

        <h3 style="font-size: 15px; margin-top: 24px;">Student's Subjects</h3>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Subject Code</th>
                    <th>Subject Name (click for syllabus)</th>
                    <th>Grade</th>
                    <th>Credit Hours</th>
                    <th>Your Mapping</th>
                    <th>Credit Hours Transferred</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subjects as $i => $subject): ?>
                    <?php $isMine = in_array((int) $subject['equivalent_course_id'], $myCourseIds, true); ?>
                    <?php $isEditable = empty($subject['equivalent_course_id']) || $isMine; ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($subject['subject_code']) ?></td>
                        <td>
                            <?php if (!empty($subject['syllabus_content'])): ?>
                                <a href="#" onclick="showSyllabusContent('<?= htmlspecialchars($subject['subject_name'], ENT_QUOTES) ?>', this); return false;"
                                   data-content="<?= htmlspecialchars($subject['syllabus_content'], ENT_QUOTES) ?>">
                                    <?= htmlspecialchars($subject['subject_name']) ?>
                                </a>
                            <?php else: ?>
                                <?= htmlspecialchars($subject['subject_name']) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($subject['grade'] ?? '—') ?></td>
                        <td><?= (int) $subject['credit_hours'] ?></td>

                        <?php if ($isEditable): ?>
                            <td>
                                <input type="hidden" name="subject_id[]" value="<?= $subject['id'] ?>">
                                <select name="equivalent_course_id[]" style="width:100%; padding:6px; border:1px solid var(--color-border); border-radius:6px;">
                                    <option value="">-- Not applicable to my courses --</option>
                                    <?php foreach ($myCourses as $c): ?>
                                        <option value="<?= $c['id'] ?>" <?= (int) $subject['equivalent_course_id'] === (int) $c['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars(($c['course_code'] ?? '') . ' — ' . $c['name'] . ' (' . $c['credits'] . ' credits)') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="number" name="credit_hours_transferred[]" min="1" style="width:80px;" value="<?= htmlspecialchars((string) ($subject['credit_hours_transferred'] ?? '')) ?>"></td>
                        <?php else: ?>
                            <td>
                                <input type="hidden" name="subject_id[]" value="<?= $subject['id'] ?>">
                                <em style="font-size:13px;"><?= htmlspecialchars(($subject['equivalent_course_code'] ?? '') . ' — ' . $subject['equivalent_course_name']) ?></em>
                                <br><small>Mapped by another SME</small>
                            </td>
                            <td><?= htmlspecialchars((string) ($subject['credit_hours_transferred'] ?? '—')) ?></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <button type="submit" class="btn-primary" style="margin-top: 16px; max-width: 240px;">Save My Mappings</button>
    </form>
</div>

<!-- Modal showing a syllabus (student's subject OR the SME's own course) -->
<div id="syllabus-modal-overlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.4); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:white; max-width:600px; width:90%; max-height:75vh; overflow-y:auto; border-radius:10px; padding:24px;">
        <h3 id="syllabus-modal-title" style="margin-top:0; color: var(--color-primary);"></h3>
        <pre id="syllabus-modal-content" style="white-space:pre-wrap; font-family:inherit; font-size:14px; line-height:1.5;"></pre>
        <button type="button" class="btn-primary" style="max-width:120px; margin-top:16px;" onclick="closeSyllabusModal()">Close</button>
    </div>
</div>

<script>
function showSyllabusContent(title, link) {
    document.getElementById('syllabus-modal-title').textContent = title;
    document.getElementById('syllabus-modal-content').textContent = link.dataset.content;
    document.getElementById('syllabus-modal-overlay').style.display = 'flex';
}
function closeSyllabusModal() {
    document.getElementById('syllabus-modal-overlay').style.display = 'none';
}
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
