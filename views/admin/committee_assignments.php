<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 950px;">
    <h1>Committee Assignments </h1>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <h3 style="font-size: 15px;">Add a committee account</h3>
    <form method="POST" action="index.php?action=admin-committee-assignments">
        <input type="hidden" name="form_type" value="add_committee_account">
        <div style="display:flex; gap:12px; flex-wrap:wrap;">
            <div class="form-group" style="flex:1; min-width:160px;">
                <label for="first_name">First name</label>
                <input type="text" id="first_name" name="first_name" required>
            </div>
            <div class="form-group" style="flex:1; min-width:160px;">
                <label for="last_name">Last name</label>
                <input type="text" id="last_name" name="last_name" required>
            </div>
        </div>
        <div style="display:flex; gap:12px; flex-wrap:wrap;">
            <div class="form-group" style="flex:1; min-width:200px;">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group" style="flex:1; min-width:160px;">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" minlength="6" required>
            </div>
        </div>
        <button type="submit" class="btn-primary">Create Committee Account</button>
    </form>

    <?php if (empty($committeeUsers)): ?>
        <p style="margin-top: 20px;">No committee accounts found yet — add one above.</p>
    <?php elseif (empty($departments)): ?>
        <p style="margin-top: 20px;">No departments found yet. Add one from the <a href="index.php?action=admin-departments">Departments</a> page first.</p>
    <?php else: ?>
        <h3 style="font-size: 15px; margin-top: 30px;">Assign a committee member to a department</h3>
        <p style="font-size: 13px; color: var(--color-text);">
            A committee member can only view and validate requests for programmes belonging to their assigned department(s).
            Programmes with no department yet remain visible to everyone.
        </p>
        <form method="POST" action="index.php?action=admin-committee-assignments">
            <input type="hidden" name="form_type" value="assign_department">
            <div class="form-group">
                <label for="user_id">Committee member</label>
                <select id="user_id" name="user_id" required>
                    <option value="">-- Select a committee member --</option>
                    <?php foreach ($committeeUsers as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></option>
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
            <button type="submit" class="btn-primary">Assign</button>
        </form>
    <?php endif; ?>

    <h3 id="assignments" style="font-size: 15px; margin-top: 30px;">Existing assignments</h3>
    <?php if (empty($assignments)): ?>
        <p>No assignments yet.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr><th>Committee Member</th><th>Department</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($assignments as $a): ?>
                    <tr>
                        <td><?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?></td>
                        <td><?= htmlspecialchars($a['department_name']) ?></td>
                        <td>
                            <form method="POST" action="index.php?action=admin-committee-assignment-delete"
                                  onsubmit="return confirm('Remove this committee assignment?');" style="display:inline;">
                                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                <button type="submit" style="background:none; border:none; padding:0; color:#c0392b; cursor:pointer; font-size:14px; text-decoration:underline;">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
