<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 950px;">
    <h1>SME Assignments </h1>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <h3 style="font-size: 15px;">Add an SME account</h3>
    <form method="POST" action="index.php?action=admin-sme-assignments">
        <input type="hidden" name="form_type" value="add_sme_account">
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
        <button type="submit" class="btn-primary">Create SME Account</button>
    </form>

    <?php if (empty($smeUsers)): ?>
        <p style="margin-top: 20px;">No SME accounts found yet — add one above.</p>
    <?php else: ?>
        <h3 style="font-size: 15px; margin-top: 30px;">Assign a course to an SME</h3>
        <form method="POST" action="index.php?action=admin-sme-assignments">
            <input type="hidden" name="form_type" value="assign_course">
            <div class="form-group">
                <label for="course_id">Course</label>
                <select id="course_id" name="course_id" required>
                    <option value="">-- Select a course --</option>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?= $course['id'] ?>">
                            <?= htmlspecialchars(($course['course_code'] ?? '') . ' — ' . $course['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="user_id">SME</label>
                <select id="user_id" name="user_id" required>
                    <option value="">-- Select an SME --</option>
                    <?php foreach ($smeUsers as $sme): ?>
                        <option value="<?= $sme['id'] ?>"><?= htmlspecialchars($sme['first_name'] . ' ' . $sme['last_name']) ?></option>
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
                <tr><th>Course</th><th>SME</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($assignments as $a): ?>
                    <tr>
                        <td><?= htmlspecialchars(($a['course_code'] ?? '') . ' — ' . $a['course_name']) ?></td>
                        <td><?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?></td>
                        <td>
                            <form method="POST" action="index.php?action=admin-sme-assignment-delete"
                                  onsubmit="return confirm('Remove this SME assignment?');" style="display:inline;">
                                <input type="hidden" name="id" value="<?= htmlspecialchars($a['ids']) ?>">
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
