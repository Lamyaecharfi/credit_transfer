<div style="max-width: 900px; margin: 30px auto 0; display: flex; gap: 20px; font-size: 14px; flex-wrap: wrap;">
    <a href="index.php?action=committee-extraction-queue">Extraction Review</a>
    <a href="index.php?action=committee-overview">Committee Overview</a>
    <a href="index.php?action=admin-institutions">Institutions</a>
    <a href="index.php?action=admin-programs">Programs</a>
    <a href="index.php?action=admin-courses">Courses</a>
    <a href="index.php?action=admin-sme-accounts">SME Accounts</a>
    <a href="index.php?action=admin-sme-assignments">SME Assignments</a>
    <?php if (currentUser()['role'] === 'admin'): ?>
        <a href="index.php?action=admin-students">Students</a>
        <a href="index.php?action=admin-departments">Departments</a>
        <a href="index.php?action=admin-committee-assignments">Committee Assignments</a>
        <a href="index.php?action=admin-committee-accounts">Committee Accounts</a>
    <?php endif; ?>
</div>
