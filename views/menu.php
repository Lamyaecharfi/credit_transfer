<?php require __DIR__ . '/layout/header.php'; ?>

<div class="page-container" style="max-width: 950px;">
    <h1>Menu </h1>
    <p>Welcome, <strong><?= htmlspecialchars(currentUser()['name']) ?></strong>.</p>

    <div class="menu-grid">

        <a href="index.php?action=profile" class="menu-tile">
            <span class="menu-tile-icon">👤</span>
            <span class="menu-tile-title">My Profile</span>
            <span class="menu-tile-desc">Update your info and change your password.</span>
        </a>

        <?php if (currentUser()['role'] === 'student'): ?>

            <a href="index.php?action=request" class="menu-tile">
                <span class="menu-tile-icon">📝</span>
                <span class="menu-tile-title">New Transfer Request</span>
                <span class="menu-tile-desc">Submit your syllabus and transcript for credit transfer.</span>
            </a>

            <a href="index.php?action=my-requests" class="menu-tile">
                <span class="menu-tile-icon">📋</span>
                <span class="menu-tile-title">My Requests</span>
                <span class="menu-tile-desc">Track the status of your submitted requests.</span>
            </a>

        <?php elseif (currentUser()['role'] === 'admin'): ?>

            <a href="index.php?action=admin-institutions" class="menu-tile">
                <span class="menu-tile-icon">🏫</span>
                <span class="menu-tile-title">Institutions</span>
                <span class="menu-tile-desc">Manage source/target institutions and MQA status.</span>
            </a>

            <a href="index.php?action=admin-programs" class="menu-tile">
                <span class="menu-tile-icon">🎓</span>
                <span class="menu-tile-title">Programs</span>
                <span class="menu-tile-desc">Manage academic programmes and MQF levels.</span>
            </a>

            <a href="index.php?action=admin-courses" class="menu-tile">
                <span class="menu-tile-icon">📚</span>
                <span class="menu-tile-title">Courses</span>
                <span class="menu-tile-desc">Manage the course catalog and syllabus content.</span>
            </a>

            <a href="index.php?action=admin-students" class="menu-tile">
                <span class="menu-tile-icon">🧑‍🎓</span>
                <span class="menu-tile-title">Students</span>
                <span class="menu-tile-desc">View every registered student and their requests.</span>
            </a>

            <a href="index.php?action=admin-sme-accounts" class="menu-tile">
                <span class="menu-tile-icon">🧑‍💼</span>
                <span class="menu-tile-title">SME Accounts</span>
                <span class="menu-tile-desc">View every registered SME account and their assignments.</span>
            </a>
            <a href="index.php?action=admin-committee-accounts" class="menu-tile">
                <span class="menu-tile-icon">🧑‍⚖️</span>
                <span class="menu-tile-title">Committee Accounts</span>
                <span class="menu-tile-desc">View every registered committee account and their department.</span>
            </a>
            <a href="index.php?action=admin-sme-assignments#assignments" class="menu-tile">
                <span class="menu-tile-icon">🔗</span>
                <span class="menu-tile-title">SME Assignments</span>
                <span class="menu-tile-desc">Assign SMEs to courses.</span>
            </a>

            <a href="index.php?action=admin-departments#programmes" class="menu-tile">
                <span class="menu-tile-icon">🏢</span>
                <span class="menu-tile-title">Departments</span>
                <span class="menu-tile-desc">Group programmes into departments (e.g. Computing, SE).</span>
            </a>

            <a href="index.php?action=admin-committee-assignments#assignments" class="menu-tile">
                <span class="menu-tile-icon">🧑‍⚖️</span>
                <span class="menu-tile-title">Committee Assignments</span>
                <span class="menu-tile-desc">Assign committee members to a department.</span>
            </a>

            <a href="index.php?action=committee-extraction-queue" class="menu-tile">
                <span class="menu-tile-icon">🔎</span>
                <span class="menu-tile-title">Extraction Review</span>
                <span class="menu-tile-desc">Requests just submitted, awaiting confirmation of the syllabus/grade extraction.</span>
            </a>

            <a href="index.php?action=committee-overview" class="menu-tile">
                <span class="menu-tile-icon">✅</span>
                <span class="menu-tile-title">Credit Transfer Committee</span>
                <span class="menu-tile-desc">Review and validate student requests by programme.</span>
            </a>

            <a href="index.php?action=admin-history" class="menu-tile">
                <span class="menu-tile-icon">🕘</span>
                <span class="menu-tile-title">History</span>
                <span class="menu-tile-desc">Every transfer request sitewide, regardless of status.</span>
            </a>

            <a href="index.php?action=admin-completed-requests" class="menu-tile">
                <span class="menu-tile-icon">🏁</span>
                <span class="menu-tile-title">Completed Requests</span>
                <span class="menu-tile-desc">Every request fully validated by the committee.</span>
            </a>

        <?php elseif (currentUser()['role'] === 'committee'): ?>

            <a href="index.php?action=committee-extraction-queue" class="menu-tile">
                <span class="menu-tile-icon">🔎</span>
                <span class="menu-tile-title">Extraction Review</span>
                <span class="menu-tile-desc">Requests just submitted, awaiting confirmation of the syllabus/grade extraction.</span>
            </a>

            <a href="index.php?action=committee-overview" class="menu-tile">
                <span class="menu-tile-icon">✅</span>
                <span class="menu-tile-title">Credit Transfer Committee</span>
                <span class="menu-tile-desc">Review and validate student requests by programme.</span>
            </a>

            <a href="index.php?action=admin-institutions" class="menu-tile">
                <span class="menu-tile-icon">🏫</span>
                <span class="menu-tile-title">Institutions</span>
                <span class="menu-tile-desc">Manage source/target institutions and MQA status.</span>
            </a>

            <a href="index.php?action=admin-programs" class="menu-tile">
                <span class="menu-tile-icon">🎓</span>
                <span class="menu-tile-title">Programs</span>
                <span class="menu-tile-desc">Manage academic programmes and MQF levels.</span>
            </a>

            <a href="index.php?action=admin-courses" class="menu-tile">
                <span class="menu-tile-icon">📚</span>
                <span class="menu-tile-title">Courses</span>
                <span class="menu-tile-desc">Manage the course catalog and syllabus content.</span>
            </a>

            <a href="index.php?action=admin-sme-accounts" class="menu-tile">
                <span class="menu-tile-icon">🧑‍💼</span>
                <span class="menu-tile-title">SME Accounts</span>
                <span class="menu-tile-desc">View every registered SME account and their assignments.</span>
            </a>

            <a href="index.php?action=admin-sme-assignments#assignments" class="menu-tile">
                <span class="menu-tile-icon">🔗</span>
                <span class="menu-tile-title">SME Assignments</span>
                <span class="menu-tile-desc">Assign SMEs to courses.</span>
            </a>


            <a href="index.php?action=committee-history" class="menu-tile">
                <span class="menu-tile-icon">🕘</span>
                <span class="menu-tile-title">History</span>
                <span class="menu-tile-desc">Every transfer request in your department(s), regardless of status.</span>
            </a>

            <a href="index.php?action=admin-completed-requests" class="menu-tile">
                <span class="menu-tile-icon">🏁</span>
                <span class="menu-tile-title">Completed Requests</span>
                <span class="menu-tile-desc">Every request fully validated by the committee.</span>
            </a>

        <?php elseif (currentUser()['role'] === 'sme'): ?>

            <a href="index.php?action=sme-dashboard" class="menu-tile">
                <span class="menu-tile-icon">🧩</span>
                <span class="menu-tile-title">Propose Mappings</span>
                <span class="menu-tile-desc">Requests still awaiting a subject mapping from you.</span>
            </a>

            <a href="index.php?action=sme-history" class="menu-tile">
                <span class="menu-tile-icon">🕘</span>
                <span class="menu-tile-title">History</span>
                <span class="menu-tile-desc">Requests that are already fully mapped.</span>
            </a>

        <?php endif; ?>

    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>