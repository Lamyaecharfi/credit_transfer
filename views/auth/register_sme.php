<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container">
    <h1>SME Registration</h1>

    <?php if (!empty($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (empty($unclaimedNames)): ?>
        <p>All known SME names have already been claimed. If this is a mistake, contact the administrator.</p>
    <?php else: ?>
        <form method="POST" action="index.php?action=register-sme">
            <div class="form-group">
                <label for="sme_directory_id">Your Name</label>
                <select id="sme_directory_id" name="sme_directory_id" required>
                    <option value="">-- Select your name --</option>
                    <?php foreach ($unclaimedNames as $entry): ?>
                        <option value="<?= $entry['id'] ?>"><?= htmlspecialchars($entry['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <small>Don't see your name? Contact the administrator to be added to the directory.</small>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">Password (min. 6 characters)</label>
                <input type="password" id="password" name="password" required minlength="6">
            </div>
            <button type="submit" class="btn-primary">Create My SME Account</button>
        </form>
    <?php endif; ?>

    <a href="index.php?action=login" class="link-secondary">Already have an account? Log in</a>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
