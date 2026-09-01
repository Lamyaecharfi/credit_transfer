<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 1100px;">
    <h1>Review Extracted Courses <a href="index.php?action=admin-programs" class="link-secondary" style="display:inline; text-align:left; font-weight:400; font-size:14px; margin-left:10px;">← Back to programs</a></h1>

    <p style="font-size: 14px; color: var(--color-text);">
        Program: <strong><?= htmlspecialchars($programName) ?></strong> —
        <?= count($extractedCourses) ?> course(s) detected in the uploaded PDF.
    </p>

    <div class="alert-error" style="font-size: 13px;">
        This extraction is automatic and can make mistakes (a course name or code pulled from the wrong spot, credits
        misread, etc.). <strong>Check every row carefully before importing</strong> — edit any field directly, and
        uncheck rows you don't want to import. Nothing is saved to the database until you click "Import Selected Courses".
    </div>

    <?php if (empty($extractedCourses)): ?>
        <p>No courses were detected. <a href="index.php?action=admin-programs">Go back</a> and try uploading again, or add courses manually from the Courses page.</p>
    <?php else: ?>
        <form method="POST" action="index.php?action=admin-course-import-review">
            <input type="hidden" name="program_id" value="<?= (int) $programId ?>">

            <table class="requests-table">
                <thead>
                    <tr>
                        <th>Import?</th>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Credits</th>
                        <th>Hours</th>
                        <th>Syllabus</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($extractedCourses as $i => $course): ?>
                        <tr>
                            <td style="text-align:center;">
                                <input type="checkbox" name="include[<?= $i ?>]" value="1" checked>
                            </td>
                            <td>
                                <input type="text" name="course_code[<?= $i ?>]" value="<?= htmlspecialchars($course['course_code']) ?>"
                                       style="width:110px; padding:6px; border:1px solid var(--color-border); border-radius:6px;">
                            </td>
                            <td>
                                <input type="text" name="name[<?= $i ?>]" value="<?= htmlspecialchars($course['name']) ?>"
                                       style="width:220px; padding:6px; border:1px solid var(--color-border); border-radius:6px;">
                            </td>
                            <td>
                                <input type="number" name="credits[<?= $i ?>]" value="<?= htmlspecialchars((string) $course['credits']) ?>" min="1"
                                       style="width:70px; padding:6px; border:1px solid var(--color-border); border-radius:6px;">
                            </td>
                            <td>
                                <input type="number" name="hours[<?= $i ?>]" value="<?= htmlspecialchars((string) $course['hours']) ?>" min="1"
                                       style="width:80px; padding:6px; border:1px solid var(--color-border); border-radius:6px;">
                            </td>
                            <td>
                                <details>
                                    <summary style="cursor:pointer; font-size:13px; color: var(--color-primary);">View / edit content</summary>
                                    <textarea name="syllabus[<?= $i ?>]" rows="6"
                                              style="width:100%; min-width:320px; padding:8px; margin-top:6px; border:1px solid var(--color-border); border-radius:6px; font-size:13px;"><?= htmlspecialchars($course['syllabus']) ?></textarea>
                                </details>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div style="display:flex; gap:12px; margin-top:20px;">
                <button type="submit" class="btn-primary" style="max-width:260px;">Import Selected Courses</button>
                <a href="index.php?action=admin-courses" class="link-secondary" style="align-self:center;">Discard and go to Courses</a>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
