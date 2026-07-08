<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container" style="max-width: 640px;">
    <h1>New Transfer Request</h1>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?action=request" enctype="multipart/form-data">

        <h3 style="font-size: 15px;">Your Original Course (source)</h3>

        <div class="form-group">
            <label for="source_institution_name">Institution Name</label>
            <input type="text" id="source_institution_name" name="source_institution_name"
                   placeholder="Ex: Kolej ABC" value="<?= htmlspecialchars($_POST['source_institution_name'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="source_course_name">Course Name</label>
            <input type="text" id="source_course_name" name="source_course_name"
                   placeholder="Ex: Database Systems" value="<?= htmlspecialchars($_POST['source_course_name'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="syllabus_file">Course Syllabus (PDF, JPG or PNG, max 5 MB)</label>
            <input type="file" id="syllabus_file" name="syllabus_file" accept=".pdf,.jpg,.jpeg,.png" required>
            <small>The content will be read automatically from this document.</small>
        </div>

        <div class="form-group">
            <label for="source_hours">Total Workload Hours</label>
            <input type="number" id="source_hours" name="source_hours" min="1"
                   value="<?= htmlspecialchars($_POST['source_hours'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="transcript">Transcript / Grade Proof (PDF, JPG or PNG, max 5 MB)</label>
            <input type="file" id="transcript" name="transcript" accept=".pdf,.jpg,.jpeg,.png" required>
            <small>Your grade will be verified manually by a staff member from this document.</small>
        </div>

        <hr style="margin: 24px 0; border: none; border-top: 1px solid var(--color-border);">

        <h3 style="font-size: 15px;">Course You Want It Recognized For (target)</h3>

        <div class="form-group">
            <label for="target_course_id">Target Course</label>
            <select id="target_course_id" name="target_course_id" required>
                <option value="">-- Select a course --</option>
                <?php foreach ($courses as $course): ?>
                    <option value="<?= $course['id'] ?>">
                        <?= htmlspecialchars($course['institution_name'] . ' — ' . $course['program_name'] . ' — ' . $course['name'] . ' (' . $course['credits'] . ' credits)') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="transfer_type">Transfer Type</label>
            <select id="transfer_type" name="transfer_type" required>
                <option value="">-- Select a type --</option>
                <option value="horizontal">Horizontal (same level)</option>
                <option value="vertical">Vertical (Diploma → Bachelor, etc.)</option>
                <option value="mooc">MOOC / micro-credential</option>
                <option value="apel_c">APEL.C (prior experiential learning)</option>
            </select>
        </div>

        <button type="submit" class="btn-primary">Submit Request</button>
    </form>

    <a href="index.php?action=my-requests" class="link-secondary">View my requests</a>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
