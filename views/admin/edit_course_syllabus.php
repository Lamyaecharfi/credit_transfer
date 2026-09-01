<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 700px;">
    <a href="index.php?action=admin-courses" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to courses</a>

    <h1><?= htmlspecialchars(($course['course_code'] ?? '') . ' — ' . $course['name']) ?> </h1>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?action=admin-course-edit&id=<?= $course['id'] ?>">
        <div class="form-group">
            <label for="syllabus">Syllabus (content, topics covered)</label>
            <textarea id="syllabus" name="syllabus" rows="10" style="width:100%; padding:10px 12px; border:1px solid var(--color-border); border-radius:6px; font-size:14px;"><?= htmlspecialchars($course['syllabus'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn-primary">Save Syllabus</button>
    </form>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
