<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 700px;">
    <a href="index.php?action=admin-institutions" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to institutions</a>

    <h1>Edit Institution </h1>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?action=admin-institution-edit&id=<?= $institution['id'] ?>">
        <div class="form-group">
            <label for="name">Institution Name</label>
            <input type="text" id="name" name="name" value="<?= htmlspecialchars($institution['name']) ?>" required>
        </div>
        <div class="form-group">
            <label for="country">Country</label>
            <input type="text" id="country" name="country" value="<?= htmlspecialchars($institution['country']) ?>" required>
        </div>
        <div class="form-group">
            <label for="mqa_accreditation_status">MQA Accreditation Status</label>
            <select id="mqa_accreditation_status" name="mqa_accreditation_status" required>
                <option value="accredited" <?= $institution['mqa_accreditation_status'] === 'accredited' ? 'selected' : '' ?>>Accredited</option>
                <option value="pending" <?= $institution['mqa_accreditation_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="not_accredited" <?= $institution['mqa_accreditation_status'] === 'not_accredited' ? 'selected' : '' ?>>Not Accredited</option>
            </select>
        </div>
        <div class="form-group">
            <label for="mqa_reference">MQA Reference Number (optional)</label>
            <input type="text" id="mqa_reference" name="mqa_reference" value="<?= htmlspecialchars($institution['mqa_reference'] ?? '') ?>">
        </div>
        <button type="submit" class="btn-primary">Save Changes</button>
    </form>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
