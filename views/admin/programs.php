<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 900px;">
    <h1>Programs </h1>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($institutions)): ?>
        <p>You need to <a href="index.php?action=admin-institutions">create an institution</a> first.</p>
    <?php else: ?>
        <h3 style="font-size: 15px;">Add a new program</h3>
        <form method="POST" action="index.php?action=admin-programs" enctype="multipart/form-data">
            <div class="form-group">
                <label for="institution_id">Institution</label>
                <select id="institution_id" name="institution_id" required>
                    <option value="">-- Select an institution --</option>
                    <?php foreach ($institutions as $inst): ?>
                        <option value="<?= $inst['id'] ?>"><?= htmlspecialchars($inst['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="name">Program Name</label>
                <input type="text" id="name" name="name" placeholder="Ex: Bachelor in Computer Science" required>
            </div>
            <div class="form-group">
                <label for="variant">Variant</label>
                <select id="variant" name="variant" required>
                    <option value="local">Local</option>
                    <option value="international">International</option>
                </select>
            </div>
            <div class="form-group">
                <label for="mqf_level">MQF Level</label>
                <select id="mqf_level" name="mqf_level" required>
                    <option value="3">Level 3 — Certificate</option>
                    <option value="4">Level 4 — Diploma</option>
                    <option value="5">Level 5 — Advanced Diploma</option>
                    <option value="6">Level 6 — Bachelor</option>
                    <option value="7">Level 7 — Master</option>
                </select>
            </div>
            <div class="form-group">
                <label for="credits_required">Total Credits Required</label>
                <input type="number" id="credits_required" name="credits_required" min="1" required>
            </div>

            <div class="form-group">
                <label for="syllabus_pdf">Course Syllabus PDF (optional)</label>
                <div class="file-input-wrap">
                    <label for="syllabus_pdf" class="file-input-btn">Choose file</label>
                    <span class="file-input-name" id="syllabus_pdf-name">No file chosen</span>
                    <input type="file" id="syllabus_pdf" name="syllabus_pdf" accept="application/pdf" style="display:none;">
                </div>
                <p style="font-size: 12px; color: var(--color-text); margin-top: 4px;">
                    If provided, every course in this document (code, name, credits, hours, syllabus content) is
                    automatically detected. You'll get a chance to review and correct everything before it's saved —
                    nothing is imported silently. Leave empty to add courses one by one instead.
                </p>
            </div>

            <button type="submit" class="btn-primary">Add Program</button>
        </form>
    <?php endif; ?>

    <h3 id="list" style="font-size: 15px; margin-top: 30px;">Existing programs</h3>

    <div class="form-group" style="max-width: 320px;">
        <label for="institution-filter">Filter by institution</label>
        <select id="institution-filter" onchange="filterPrograms()" style="width:100%; padding:8px; border:1px solid var(--color-border); border-radius:6px;">
            <option value="">-- All institutions --</option>
            <?php foreach ($institutions as $inst): ?>
                <option value="<?= $inst['id'] ?>"><?= htmlspecialchars($inst['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <table class="requests-table" id="programs-table">
        <thead>
            <tr><th>Program</th><th>Institution</th><th>MQF Level</th><th>Credits Required</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach ($programs as $prog): ?>
                <tr data-institution-id="<?= $prog['institution_id'] ?>">
                    <td><?= htmlspecialchars(Program::displayName($prog['name'], $prog['variant'])) ?></td>
                    <td><?= htmlspecialchars($prog['institution_name']) ?></td>
                    <td><?= htmlspecialchars((string) $prog['mqf_level']) ?></td>
                    <td><?= htmlspecialchars((string) $prog['credits_required']) ?></td>
                    <td style="display:flex; gap:10px; align-items:center;">
                        <a href="index.php?action=admin-program-edit&id=<?= $prog['id'] ?>">Edit</a>
                        <form method="POST" action="index.php?action=admin-program-delete"
                              onsubmit="return confirm('Delete this program? This also deletes all its courses (SME assignments too). This cannot be undone.');"
                              style="display:inline;">
                            <input type="hidden" name="id" value="<?= $prog['id'] ?>">
                            <button type="submit" style="background:none; border:none; padding:0; color:#c0392b; cursor:pointer; font-size:14px; text-decoration:underline;">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
function filterPrograms() {
    const institutionId = document.getElementById('institution-filter').value;
    document.querySelectorAll('#programs-table tbody tr').forEach(row => {
        row.style.display = (!institutionId || row.dataset.institutionId === institutionId) ? '' : 'none';
    });
}
</script>
<style>
.file-input-wrap {
    display: flex;
    align-items: center;
    gap: 12px;
}
.file-input-btn {
    background: var(--color-primary);
    color: white;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
}
.file-input-btn:hover {
    background: var(--color-primary-light);
}
.file-input-name {
    font-size: 13px;
    color: var(--color-text);
}
</style>

<script>
document.getElementById('syllabus_pdf').addEventListener('change', function (e) {
    document.getElementById('syllabus_pdf-name').textContent = e.target.files.length > 0 ? e.target.files[0].name : 'No file chosen';
});
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
