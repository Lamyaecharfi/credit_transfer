<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container">
    <h1>Create a Student Account</h1>

    <?php if (!empty($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="index.php?action=register">
        <div class="form-group">
            <label for="first_name">First Name</label>
            <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="last_name">Last Name</label>
            <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="student_number">Student Number</label>
            <input type="text" id="student_number" name="student_number" value="<?= htmlspecialchars($_POST['student_number'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="password">Password (min. 6 characters)</label>
            <input type="password" id="password" name="password" required minlength="6">
        </div>
        <button type="submit" class="btn-primary">Create My Account</button>
    </form>

    <a href="index.php?action=login" class="link-secondary">Already have an account? Log in</a>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
