<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 900px;">
    <h1>Courses </h1>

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
                        <?php $variantLabel = $prog['variant'] === 'international' ? 'International' : 'Local'; ?>
                        <option value="<?= $prog['id'] ?>"><?= htmlspecialchars($prog['institution_name'] . ' — ' . $prog['name'] . ' (' . $variantLabel . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="course_code">Course Code (optional)</label>
                <input type="text" id="course_code" name="course_code" placeholder="Ex: CIT 0513">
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

    <h3 id="list" style="font-size: 15px; margin-top: 30px;">Existing courses</h3>

    <div style="display:flex; gap:12px; flex-wrap:wrap; margin-bottom:10px;">
        <div class="form-group" style="flex:1; min-width:220px; margin-bottom:0;">
            <label for="institution-filter">Filter by institution</label>
            <select id="institution-filter" onchange="onInstitutionFilterChange()" style="width:100%; padding:8px; border:1px solid var(--color-border); border-radius:6px;">
                <option value="">-- All institutions --</option>
                <?php foreach ($institutionsForFilter as $inst): ?>
                    <option value="<?= $inst['id'] ?>"><?= htmlspecialchars($inst['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="flex:1; min-width:220px; margin-bottom:0;">
            <label for="program-filter">Filter by program</label>
            <select id="program-filter" onchange="filterCourses()" style="width:100%; padding:8px; border:1px solid var(--color-border); border-radius:6px;">
                <option value="">-- All programs --</option>
                <?php foreach ($programs as $prog): ?>
                    <?php $variantLabel = $prog['variant'] === 'international' ? 'International' : 'Local'; ?>
                    <option value="<?= $prog['id'] ?>" data-institution-id="<?= $prog['institution_id'] ?>">
                        <?= htmlspecialchars($prog['name'] . ' (' . $variantLabel . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <input type="text" id="course-filter" placeholder="Filter by name or code..." oninput="filterCourses()"
           style="width:100%; padding:10px 12px; margin-bottom:10px; border:1px solid var(--color-border); border-radius:6px; font-size:14px;">
    <table class="requests-table" id="courses-table">
        <thead>
            <tr><th>Course</th><th>Program</th><th>Institution</th><th>Credits</th><th>Hours</th><th>Syllabus</th><th></th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach ($courses as $course): ?>
                <?php $courseVariantLabel = ($course['program_variant'] ?? 'local') === 'international' ? 'International' : 'Local'; ?>
                <tr data-institution-id="<?= $course['institution_id'] ?>" data-program-id="<?= $course['program_id'] ?>">
                    <td><?= htmlspecialchars(($course['course_code'] ?? '') . ' — ' . $course['name']) ?></td>
                    <td><?= htmlspecialchars($course['program_name']) ?> <span style="color: var(--color-text);">(<?= $courseVariantLabel ?>)</span></td>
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
                    <td>
                        <form method="POST" action="index.php?action=admin-course-delete"
                              onsubmit="return confirm('Delete this course? Any existing student subject mapped to it will be reset to pending (not deleted). This cannot be undone.');"
                              style="display:inline;">
                            <input type="hidden" name="id" value="<?= $course['id'] ?>">
                            <button type="submit" style="background:none; border:none; padding:0; color:#c0392b; cursor:pointer; font-size:14px; text-decoration:underline;">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
// When the institution filter changes, narrow down the program filter's
// options to that institution's programs, then re-apply all filters.
function onInstitutionFilterChange() {
    const institutionId = document.getElementById('institution-filter').value;
    const programSelect = document.getElementById('program-filter');

    Array.from(programSelect.options).forEach(option => {
        if (!option.value) return; // keep "-- All programs --"
        option.hidden = institutionId !== '' && option.dataset.institutionId !== institutionId;
    });

    // Reset the program filter if it no longer matches the chosen institution
    const selectedOption = programSelect.options[programSelect.selectedIndex];
    if (selectedOption && selectedOption.hidden) {
        programSelect.value = '';
    }

    filterCourses();
}

function filterCourses() {
    const textQuery = document.getElementById('course-filter').value.toLowerCase();
    const institutionId = document.getElementById('institution-filter').value;
    const programId = document.getElementById('program-filter').value;

    document.querySelectorAll('#courses-table tbody tr').forEach(row => {
        const matchesText = !textQuery || row.textContent.toLowerCase().includes(textQuery);
        const matchesInstitution = !institutionId || row.dataset.institutionId === institutionId;
        const matchesProgram = !programId || row.dataset.programId === programId;
        row.style.display = (matchesText && matchesInstitution && matchesProgram) ? '' : 'none';
    });
}
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
