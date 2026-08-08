<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/nav.php'; ?>

<div class="page-container" style="max-width: 950px;">
    <h1>SME Assignments</h1>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($smeUsers)): ?>
        <p>No SME accounts found yet. Register an account normally, then change its role to <code>sme</code> in phpMyAdmin (table <code>users</code>).</p>
    <?php else: ?>
        <h3 style="font-size: 15px;">Assign an SME to a course</h3>
        <form method="POST" action="index.php?action=admin-sme-assignments">
            <div class="form-group">
                <label for="user_id">SME</label>
                <select id="user_id" name="user_id" required>
                    <option value="">-- Select an SME --</option>
                    <?php foreach ($smeUsers as $sme): ?>
                        <option value="<?= $sme['id'] ?>"><?= htmlspecialchars($sme['first_name'] . ' ' . $sme['last_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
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
            <button type="submit" class="btn-primary">Assign</button>
        </form>
    <?php endif; ?>

    <h3 style="font-size: 15px; margin-top: 30px;">Existing assignments</h3>
    <?php if (empty($assignments)): ?>
        <p>No assignments yet.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr><th>Course</th><th>SME</th></tr>
            </thead>
            <tbody>
                <?php foreach ($assignments as $a): ?>
                    <tr>
                        <td><?= htmlspecialchars(($a['course_code'] ?? '') . ' — ' . $a['course_name']) ?></td>
                        <td><?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
