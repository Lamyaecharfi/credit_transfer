<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 900px;">
    <h1>Courses</h1>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($programs)): ?>
        <p>You need to <a href="index.php?action=admin-programs">create a program</a> first.</p>
    <?php else: ?>
        <h3 style="font-size: 15px;">Add a new course</h3>
        <form method="POST" action="index.php?action=admin-courses">
            <div class="form-group">
                <label for="program_id">Program</label>
                <select id="program_id" name="program_id" required>
                    <option value="">-- Select a program --</option>
                    <?php foreach ($programs as $prog): ?>
                        <option value="<?= $prog['id'] ?>"><?= htmlspecialchars($prog['institution_name'] . ' — ' . $prog['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="name">Course Name</label>
                <input type="text" id="name" name="name" placeholder="Ex: Database Systems" required>
            </div>
            <div class="form-group">
                <label for="credits">Credits</label>
                <input type="number" id="credits" name="credits" min="1" required>
            </div>
            <div class="form-group">
                <label for="hours">Total Workload Hours</label>
                <input type="number" id="hours" name="hours" min="1" required>
            </div>
            <div class="form-group">
                <label for="syllabus">Syllabus (content, topics covered — used for comparison)</label>
                <textarea id="syllabus" name="syllabus" rows="4" style="width:100%; padding:10px 12px; border:1px solid var(--color-border); border-radius:6px; font-size:14px;" required></textarea>
            </div>
            <button type="submit" class="btn-primary">Add Course</button>
        </form>
    <?php endif; ?>

    <h3 style="font-size: 15px; margin-top: 30px;">Existing courses</h3>
    <input type="text" id="course-filter" placeholder="Filter by name or code..." oninput="filterCourses()"
           style="width:100%; padding:10px 12px; margin-bottom:10px; border:1px solid var(--color-border); border-radius:6px; font-size:14px;">
    <table class="requests-table" id="courses-table">
        <thead>
            <tr><th>Course</th><th>Program</th><th>Institution</th><th>Credits</th><th>Hours</th><th>Syllabus</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach ($courses as $course): ?>
                <tr>
                    <td><?= htmlspecialchars(($course['course_code'] ?? '') . ' — ' . $course['name']) ?></td>
                    <td><?= htmlspecialchars($course['program_name']) ?></td>
                    <td><?= htmlspecialchars($course['institution_name']) ?></td>
                    <td><?= htmlspecialchars((string) $course['credits']) ?></td>
                    <td><?= htmlspecialchars((string) $course['hours']) ?></td>
                    <td>
                        <?php if (!empty($course['syllabus'])): ?>
                            <span class="status-badge status-approved">yes</span>
                        <?php else: ?>
                            <span class="status-badge status-rejected">missing</span>
                        <?php endif; ?>
                    </td>
                    <td><a href="index.php?action=admin-course-edit&id=<?= $course['id'] ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
function filterCourses() {
    const query = document.getElementById('course-filter').value.toLowerCase();
    document.querySelectorAll('#courses-table tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(query) ? '' : 'none';
    });
}
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
