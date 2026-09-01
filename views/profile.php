<?php require __DIR__ . '/layout/header.php'; ?>

<div class="page-container" style="max-width: 600px;">
    <h1>My Profile </h1>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <p style="font-size: 13px; color: var(--color-text);">
        <span class="status-badge status-approved"><?= htmlspecialchars(strtoupper($user['role'])) ?></span>
        &nbsp;<?= htmlspecialchars($user['email']) ?>
    </p>

    <form method="POST" action="index.php?action=profile">
        <h3 style="font-size: 15px;">Basic Information</h3>
        <div class="form-group">
            <label for="first_name">First Name</label>
            <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($user['first_name']) ?>" required>
        </div>
        <div class="form-group">
            <label for="last_name">Last Name</label>
            <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($user['last_name']) ?>">
        </div>

        <?php if ($user['role'] === 'student' && $student !== null): ?>
            <h3 style="font-size: 15px; margin-top: 24px;">Student Information</h3>
            <div class="form-group">
                <label>Student ID</label>
                <input type="text" value="<?= htmlspecialchars($student['student_number']) ?>" disabled>
            </div>
            <div class="form-group">
                <label for="nationality">Nationality</label>
                <input type="text" id="nationality" name="nationality" value="<?= htmlspecialchars($student['nationality'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="ic_number">IC Number</label>
                <input type="text" id="ic_number" name="ic_number" value="<?= htmlspecialchars($student['ic_number'] ?? '') ?>">
            </div>
        <?php endif; ?>

        <?php if ($user['role'] === 'sme'): ?>
            <h3 style="font-size: 15px; margin-top: 24px;">My Assigned Courses</h3>
            <?php if (empty($myCourses)): ?>
                <p style="font-size:14px;">No courses assigned yet. Contact the administrator.</p>
            <?php else: ?>
                <p>
                    <?php foreach ($myCourses as $c): ?>
                        <span class="status-badge status-approved" style="margin-right:6px;"><?= htmlspecialchars(($c['course_code'] ?? '') . ' — ' . $c['name']) ?></span>
                    <?php endforeach; ?>
                </p>
            <?php endif; ?>
        <?php endif; ?>

        <h3 style="font-size: 15px; margin-top: 24px;">Change Password (optional)</h3>
        <div class="form-group">
            <label for="current_password">Current Password</label>
            <input type="password" id="current_password" name="current_password" placeholder="Required only if changing password">
        </div>
        <div class="form-group">
            <label for="new_password">New Password (min. 6 characters)</label>
            <input type="password" id="new_password" name="new_password" minlength="6" placeholder="Leave blank to keep current password">
        </div>

        <button type="submit" class="btn-primary">Save Changes</button>
    </form>

    <a href="index.php?action=menu" class="link-secondary">← Back to Menu</a>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
