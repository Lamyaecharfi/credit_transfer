<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container" style="max-width: 760px;">
    <h1>New Credit Transfer Request </h1>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?action=request" enctype="multipart/form-data" id="transfer-request-form">

        <h3 style="font-size: 15px;">Student Information</h3>

        <div class="form-group">
            <label>Name</label>
            <input type="text" value="<?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?>" disabled>
        </div>
        <div class="form-group">
            <label>Student ID</label>
            <input type="text" value="<?= htmlspecialchars($student['student_number']) ?>" disabled>
        </div>
        <div class="form-group">
            <label for="nationality">Nationality</label>
            <input type="text" id="nationality" name="nationality" value="<?= htmlspecialchars($student['nationality'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="ic_number">IC Number</label>
            <input type="text" id="ic_number" name="ic_number" value="<?= htmlspecialchars($student['ic_number'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="academic_year">Academic Year</label>
            <input type="text" id="academic_year" name="academic_year" placeholder="Ex: 2025/2026" value="<?= htmlspecialchars($_POST['academic_year'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="semester">Semester</label>
            <input type="text" id="semester" name="semester" placeholder="Ex: Semester 1" value="<?= htmlspecialchars($_POST['semester'] ?? '') ?>" required>
        </div>

        <hr style="margin: 24px 0; border: none; border-top: 1px solid var(--color-border);">

        <h3 style="font-size: 15px;">Previous Programme Information</h3>

        <div class="form-group">
            <label for="source_institution_name">Name of Institution</label>
            <input type="text" id="source_institution_name" name="source_institution_name" value="<?= htmlspecialchars($_POST['source_institution_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="source_programme_name">Programme</label>
            <input type="text" id="source_programme_name" name="source_programme_name" value="<?= htmlspecialchars($_POST['source_programme_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="level_of_studies">Level of Studies</label>
            <input type="text" id="level_of_studies" name="level_of_studies" placeholder="Ex: Diploma, Foundation, Matriculation" value="<?= htmlspecialchars($_POST['level_of_studies'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="year_completed">Year Completed</label>
            <input type="text" id="year_completed" name="year_completed" placeholder="Ex: 2025" value="<?= htmlspecialchars($_POST['year_completed'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="transfer_type">Transfer Type</label>
            <select id="transfer_type" name="transfer_type" required>
                <option value="">-- Select a type --</option>
                <option value="horizontal" <?= ($_POST['transfer_type'] ?? '') === 'horizontal' ? 'selected' : '' ?>>Horizontal (same level)</option>
                <option value="vertical" <?= ($_POST['transfer_type'] ?? '') === 'vertical' ? 'selected' : '' ?>>Vertical (Diploma → Bachelor, etc.)</option>
                <option value="mooc" <?= ($_POST['transfer_type'] ?? '') === 'mooc' ? 'selected' : '' ?>>MOOC / micro-credential</option>
                <option value="apel_c" <?= ($_POST['transfer_type'] ?? '') === 'apel_c' ? 'selected' : '' ?>>APEL.C (prior experiential learning)</option>
            </select>
        </div>
        <div class="form-group">
            <label for="syllabus_file">Syllabus (PDF, JPG or PNG, max 5 MB)</label>
            <div class="file-input-wrap">
                <label for="syllabus_file" class="file-input-btn">Choose file</label>
                <span class="file-input-name" id="syllabus_file-name">No file chosen</span>
                <input type="file" id="syllabus_file" name="syllabus_file" accept=".pdf,.jpg,.jpeg,.png" required style="display:none;">
            </div>
        </div>
        <div class="form-group">
            <label for="transcript">Transcript (PDF, JPG or PNG, max 5 MB)</label>
            <div class="file-input-wrap">
                <label for="transcript" class="file-input-btn">Choose file</label>
                <span class="file-input-name" id="transcript-name">No file chosen</span>
                <input type="file" id="transcript" name="transcript" accept=".pdf,.jpg,.jpeg,.png" required style="display:none;">
            </div>
        </div>

        <hr style="margin: 24px 0; border: none; border-top: 1px solid var(--color-border);">

        <h3 style="font-size: 15px;">Target Programme (UNITEN)</h3>
        <div class="form-group">
            <label for="target_program_id">Programme</label>
            <select id="target_program_id" name="target_program_id" required>
                <option value="">-- Select a programme --</option>
                <?php foreach ($programs as $program): ?>
                    <option value="<?= $program['id'] ?>" <?= (int) ($_POST['target_program_id'] ?? 0) === (int) $program['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($program['institution_name'] . ' — ' . Program::displayName($program['name'], $program['variant'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn-primary">Submit Request</button>
    </form>

    <a href="index.php?action=my-requests" class="link-secondary">View my requests</a>
</div>

<!-- Loading overlay shown while the syllabus/transcript are being processed -->
<div id="processing-overlay" style="display:none; position:fixed; inset:0; background:rgba(255,255,255,0.92); z-index:2000; align-items:center; justify-content:center; flex-direction:column;">
    <div style="border:4px solid var(--color-border); border-top-color:var(--color-primary); border-radius:50%; width:44px; height:44px; animation:spin 0.8s linear infinite;"></div>
    <p style="margin-top:18px; font-weight:600; color:var(--color-primary);">Processing your documents…</p>
    <p style="font-size:13px; color:var(--color-text); max-width:320px; text-align:center;">Reading your syllabus and transcript can take up to a minute for scanned files. Please don't close this page.</p>
</div>

<style>
@keyframes spin { to { transform: rotate(360deg); } }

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
document.getElementById('transfer-request-form').addEventListener('submit', function () {
    document.getElementById('processing-overlay').style.display = 'flex';
});

['syllabus_file', 'transcript'].forEach(function (id) {
    document.getElementById(id).addEventListener('change', function (e) {
        var nameSpan = document.getElementById(id + '-name');
        nameSpan.textContent = e.target.files.length > 0 ? e.target.files[0].name : 'No file chosen';
    });
});
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
