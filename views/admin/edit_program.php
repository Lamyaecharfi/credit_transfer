<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 700px;">
    <a href="index.php?action=admin-programs" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to programs</a>

    <h1>Edit Program </h1>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?action=admin-program-edit&id=<?= $program['id'] ?>">
        <div class="form-group">
            <label for="institution_id">Institution</label>
            <select id="institution_id" name="institution_id" required>
                <?php foreach ($institutions as $inst): ?>
                    <option value="<?= $inst['id'] ?>" <?= (int) $program['institution_id'] === (int) $inst['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($inst['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="name">Program Name</label>
            <input type="text" id="name" name="name" value="<?= htmlspecialchars($program['name']) ?>" required>
        </div>
        <div class="form-group">
            <label for="variant">Variant</label>
            <select id="variant" name="variant" required>
                <option value="local" <?= $program['variant'] === 'local' ? 'selected' : '' ?>>Local</option>
                <option value="international" <?= $program['variant'] === 'international' ? 'selected' : '' ?>>International</option>
            </select>
        </div>
        <div class="form-group">
            <label for="mqf_level">MQF Level</label>
            <select id="mqf_level" name="mqf_level" required>
                <?php foreach ([3 => 'Certificate', 4 => 'Diploma', 5 => 'Advanced Diploma', 6 => 'Bachelor', 7 => 'Master'] as $level => $label): ?>
                    <option value="<?= $level ?>" <?= (int) $program['mqf_level'] === $level ? 'selected' : '' ?>>Level <?= $level ?> — <?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="credits_required">Total Credits Required</label>
            <input type="number" id="credits_required" name="credits_required" min="1" value="<?= htmlspecialchars((string) $program['credits_required']) ?>" required>
        </div>
        <button type="submit" class="btn-primary">Save Changes</button>
    </form>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
