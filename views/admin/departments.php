<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 950px;">
    <h1>Departments </h1>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <h3 style="font-size: 15px;">Add a new department</h3>
    <form method="POST" action="index.php?action=admin-departments">
        <input type="hidden" name="form_type" value="add_department">
        <div class="form-group">
            <label for="name">Department name</label>
            <input type="text" id="name" name="name" placeholder="Ex: Computing (CS/SN/AI)" required>
        </div>
        <button type="submit" class="btn-primary">Add Department</button>
    </form>

    <h3 style="font-size: 15px; margin-top: 30px;">Assign a programme to a department</h3>
    <?php if (empty($departments)): ?>
        <p style="font-size:14px;">Add a department above first.</p>
    <?php else: ?>
        <form method="POST" action="index.php?action=admin-departments">
            <input type="hidden" name="form_type" value="assign_program">
            <div class="form-group">
                <label for="program_id">Programme</label>
                <select id="program_id" name="program_id" required>
                    <option value="">-- Select a programme --</option>
                    <?php foreach ($programs as $p): ?>
                        <option value="<?= $p['id'] ?>">
                            <?= htmlspecialchars($p['institution_name'] . ' — ' . Program::displayName($p['name'], $p['variant'])) ?>
                            <?= !empty($p['department_name']) ? ' [' . $p['department_name'] . ']' : ' [Unassigned]' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="department_id">Department</label>
                <select id="department_id" name="department_id" required>
                    <option value="">-- Select a department --</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn-primary">Assign Programme</button>
        </form>
    <?php endif; ?>

    <h3 id="programmes" style="font-size: 15px; margin-top: 30px;">All programmes</h3>
    <?php if (empty($programs)): ?>
        <p>No programmes found.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr><th>Programme</th><th>Department</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($programs as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['institution_name'] . ' — ' . Program::displayName($p['name'], $p['variant'])) ?></td>
                        <td>
                            <?php if (!empty($p['department_name'])): ?>
                                <span class="status-badge status-approved"><?= htmlspecialchars($p['department_name']) ?></span>
                            <?php else: ?>
                                <span class="status-badge status-submitted">Unassigned</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($p['department_id'])): ?>
                                <form method="POST" action="index.php?action=admin-department-program-unassign"
                                      onsubmit="return confirm('Unassign this programme from its department?');" style="display:inline;">
                                    <input type="hidden" name="program_id" value="<?= $p['id'] ?>">
                                    <button type="submit" style="background:none; border:none; padding:0; color:#c0392b; cursor:pointer; font-size:14px; text-decoration:underline;">Unassign</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
