<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 900px;">
    <h1>Institutions </h1>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <h3 style="font-size: 15px;">Add a new institution</h3>
    <form method="POST" action="index.php?action=admin-institutions">
        <div class="form-group">
            <label for="name">Institution Name</label>
            <input type="text" id="name" name="name" required>
        </div>
        <div class="form-group">
            <label for="country">Country</label>
            <input type="text" id="country" name="country" value="Malaysia" required>
        </div>
        <div class="form-group">
            <label for="mqa_accreditation_status">MQA Accreditation Status</label>
            <select id="mqa_accreditation_status" name="mqa_accreditation_status" required>
                <option value="accredited">Accredited</option>
                <option value="pending">Pending</option>
                <option value="not_accredited">Not Accredited</option>
            </select>
        </div>
        <div class="form-group">
            <label for="mqa_reference">MQA Reference Number (optional)</label>
            <input type="text" id="mqa_reference" name="mqa_reference" placeholder="Ex: MQA/FA0662">
        </div>
        <button type="submit" class="btn-primary">Add Institution</button>
    </form>

    <h3 id="list" style="font-size: 15px; margin-top: 30px;">Existing institutions</h3>
    <table class="requests-table">
        <thead>
            <tr><th>Name</th><th>Country</th><th>MQA Status</th><th>Reference</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach ($institutions as $inst): ?>
                <tr>
                    <td><?= htmlspecialchars($inst['name']) ?></td>
                    <td><?= htmlspecialchars($inst['country']) ?></td>
                    <td><span class="status-badge status-<?= $inst['mqa_accreditation_status'] === 'accredited' ? 'approved' : 'submitted' ?>"><?= htmlspecialchars($inst['mqa_accreditation_status']) ?></span></td>
                    <td><?= htmlspecialchars($inst['mqa_reference'] ?? '—') ?></td>
                    <td style="display:flex; gap:10px; align-items:center;">
                        <a href="index.php?action=admin-institution-edit&id=<?= $inst['id'] ?>">Edit</a>
                        <form method="POST" action="index.php?action=admin-institution-delete"
                              onsubmit="return confirm('Delete this institution? This also deletes all its programs and courses (SME assignments too). This cannot be undone.');"
                              style="display:inline;">
                            <input type="hidden" name="id" value="<?= $inst['id'] ?>">
                            <button type="submit" style="background:none; border:none; padding:0; color:#c0392b; cursor:pointer; font-size:14px; text-decoration:underline;">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
