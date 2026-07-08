<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 900px;">
    <h1>Programs</h1>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($institutions)): ?>
        <p>You need to <a href="index.php?action=admin-institutions">create an institution</a> first.</p>
    <?php else: ?>
        <h3 style="font-size: 15px;">Add a new program</h3>
        <form method="POST" action="index.php?action=admin-programs">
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
            <button type="submit" class="btn-primary">Add Program</button>
        </form>
    <?php endif; ?>

    <h3 style="font-size: 15px; margin-top: 30px;">Existing programs</h3>
    <table class="requests-table">
        <thead>
            <tr><th>Program</th><th>Institution</th><th>MQF Level</th><th>Credits Required</th></tr>
        </thead>
        <tbody>
            <?php foreach ($programs as $prog): ?>
                <tr>
                    <td><?= htmlspecialchars($prog['name']) ?></td>
                    <td><?= htmlspecialchars($prog['institution_name']) ?></td>
                    <td><?= htmlspecialchars((string) $prog['mqf_level']) ?></td>
                    <td><?= htmlspecialchars((string) $prog['credits_required']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
