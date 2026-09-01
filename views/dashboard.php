<?php require __DIR__ . '/layout/header.php'; ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>

<div class="page-container" style="max-width: 1100px;">
    <h1>Dashboard </h1>
    <p>Welcome, <strong><?= htmlspecialchars(currentUser()['name']) ?></strong>.</p>

    <?php if (currentUser()['role'] === 'student'): ?>

        <div class="stat-grid">
            <a href="index.php?action=my-requests" class="stat-card" style="text-decoration:none; color:inherit;">
                <span class="stat-value"><?= count($requests) ?></span>
                <span class="stat-label">My Requests</span>
            </a>
            <a href="index.php?action=student-notifications" class="stat-card" style="text-decoration:none; color:inherit;">
                <span class="stat-value"><?= count($notifications) ?></span>
                <span class="stat-label">Unread Notifications</span>
            </a>
        </div>

        <?php if (empty($requests)): ?>
            <div class="chart-card">
                <p>You haven't submitted any transfer request yet.</p>
                <a href="index.php?action=request" class="btn-primary" style="display:inline-block; width:auto; padding:10px 20px; text-decoration:none;">Submit a request</a>
            </div>
        <?php else: ?>
            <?php foreach ($requests as $i => $req): ?>
                <?php
                    $total = (int) $req['total_subjects'];
                    $mapped = (int) $req['mapped_subjects'];
                    $validatedCount = (int) $req['validated_subjects'];
                    $stepMappedClass = $total > 0 && $mapped === $total ? 'done' : ($mapped > 0 ? 'active' : '');
                    $stepValidatedClass = !empty($req['validated_by']) ? 'done' : ($stepMappedClass === 'done' ? 'active' : '');
                ?>
                <div class="request-card">
                    <div class="chart-wrap"><canvas id="chart-student-<?= $i ?>"></canvas></div>
                    <div style="flex:1; min-width:260px;">
                        <h3 style="margin:0 0 6px;"><?= htmlspecialchars($req['target_program_name']) ?></h3>
                        <span class="status-badge status-<?= $req['status'] === 'done' ? 'approved' : 'submitted' ?>"><?= htmlspecialchars(str_replace('_', ' ', $req['status'])) ?></span>
                        <p style="font-size:13px; color:var(--color-text); margin:10px 0 0;">
                            <?= $validatedCount ?> subjects validated ·
                            <?= (int) $req['total_credits_transferred'] ?> credit hours transferred
                        </p>
                        <div class="timeline">
                            <div class="timeline-step done"><div class="dot">✓</div>Submitted</div>
                            <div class="timeline-step <?= $stepMappedClass ?>"><div class="dot"><?= $stepMappedClass === 'done' ? '✓' : '2' ?></div>Subjects Mapped</div>
                            <div class="timeline-step <?= $stepValidatedClass ?>"><div class="dot"><?= $stepValidatedClass === 'done' ? '✓' : '3' ?></div>Validated</div>
                        </div>
                        <a href="index.php?action=my-request-detail&id=<?= $req['id'] ?>" class="link-secondary" style="text-align:left; margin-top:10px;">View full details →</a>
                    </div>
                </div>
            <?php endforeach; ?>

            <script>
            <?php foreach ($requests as $i => $req): ?>
                <?php
                    $total = (int) $req['total_subjects'];
                    $validated = (int) $req['validated_subjects'];
                    $noEquivalent = (int) $req['no_equivalent_subjects'];
                    $pending = max($total - $validated - $noEquivalent, 0);
                    $isFailed = ($req['status'] ?? '') === 'failed';
                ?>
                <?php if ($isFailed): ?>
                new Chart(document.getElementById('chart-student-<?= $i ?>'), {
                    type: 'doughnut',
                    data: {
                        labels: ['Failed — No Equivalent Found'],
                        datasets: [{ data: [1], backgroundColor: ['#b91c1c'] }]
                    },
                    options: { plugins: { legend: { display: false } }, cutout: '65%' }
                });
                <?php else: ?>
                new Chart(document.getElementById('chart-student-<?= $i ?>'), {
                    type: 'doughnut',
                    data: {
                        labels: ['Transferred', 'No Equivalent Found', 'Still In Progress'],
                        datasets: [{
                            data: [<?= $validated ?>, <?= $noEquivalent ?>, <?= $pending ?>],
                            backgroundColor: ['#2f6f5e', '#b91c1c', '#d7dae0']
                        }]
                    },
                    options: { plugins: { legend: { display: false } }, cutout: '65%' }
                });
                <?php endif; ?>
            <?php endforeach; ?>
            </script>
        <?php endif; ?>

    <?php elseif (in_array(currentUser()['role'], ['admin', 'committee'], true)): ?>

        <?php if (currentUser()['role'] === 'admin'): ?>
            <div class="stat-grid">
                <a href="index.php?action=admin-institutions#list" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $stats['institutions'] ?></span><span class="stat-label">Institutions</span></a>
                <a href="index.php?action=admin-programs#list" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $stats['programs'] ?></span><span class="stat-label">Programs</span></a>
                <a href="index.php?action=admin-courses#list" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $stats['courses'] ?></span><span class="stat-label">Courses</span></a>
                <a href="index.php?action=admin-students" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $stats['students'] ?></span><span class="stat-label">Students</span></a>
                <a href="index.php?action=admin-sme-accounts" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $stats['sme_users'] ?></span><span class="stat-label">SME Accounts</span></a>
                <a href="index.php?action=admin-sme-assignments#assignments" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $stats['sme_assignments'] ?></span><span class="stat-label">SME Assignments</span></a>
                <a href="index.php?action=admin-departments#programmes" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $stats['departments'] ?></span><span class="stat-label">Departments</span></a>
                <a href="index.php?action=admin-committee-assignments#assignments" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $stats['committee_assignments'] ?></span><span class="stat-label">Committee Assignments</span></a>
                <a href="index.php?action=admin-committee-accounts" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $stats['committee_accounts'] ?></span><span class="stat-label">Committee Accounts</span></a>
                <a href="index.php?action=committee-extraction-queue" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $stats['extraction_review'] ?></span><span class="stat-label">Extraction Review</span></a>
                <a href="index.php?action=committee-overview" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $stats['total_requests'] ?></span><span class="stat-label">Total Requests</span></a>
                <a href="index.php?action=admin-completed-requests" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $stats['done_requests'] ?></span><span class="stat-label">Completed</span></a>
                <a href="index.php?action=admin-history" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $stats['done_requests'] ?></span><span class="stat-label">History</span></a>
                <a href="index.php?action=admin-pending-sitewide" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $stats['pending_sitewide'] ?></span><span class="stat-label">Pending Sitewide</span></a>
            </div>
        <?php elseif (currentUser()['role'] === 'committee'): ?>
            <div class="stat-grid">
                <a href="index.php?action=committee-my-subjects&type=awaiting_validation" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $committeeStats['awaiting_validation'] ?></span><span class="stat-label">Awaiting Validation</span></a>
                <a href="index.php?action=committee-my-subjects&type=proposed_by_others" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $committeeStats['proposed_by_others'] ?></span><span class="stat-label">Proposed by Other Committee</span></a>
                <a href="index.php?action=committee-my-subjects&type=my_proposed" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $committeeStats['my_proposed'] ?></span><span class="stat-label">My Proposed Mappings</span></a>
                <a href="index.php?action=committee-my-subjects&type=my_verified" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $committeeStats['my_verified'] ?></span><span class="stat-label">My Verified Mappings</span></a>
                <a href="index.php?action=committee-my-subjects&type=validated" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $committeeStats['validated'] ?></span><span class="stat-label">Validated (2 Committees)</span></a>
                <a href="index.php?action=committee-extraction-queue" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $committeeStats['extraction_review'] ?></span><span class="stat-label">Extraction Review</span></a>
                <a href="index.php?action=committee-overview" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $committeeStats['total_requests'] ?></span><span class="stat-label">Total Requests</span></a>
                <a href="index.php?action=admin-completed-requests" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $committeeStats['completed'] ?></span><span class="stat-label">Completed Requests</span></a>
                <a href="index.php?action=committee-history" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $committeeStats['completed'] ?></span><span class="stat-label">History</span></a>
                <a href="index.php?action=committee-notifications" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= count($notifications) ?></span><span class="stat-label">Unread Notifications</span></a>
            </div>

            <h3 style="font-size: 15px; margin-top: 24px;">Catalog Management</h3>
            <div class="stat-grid">
                <a href="index.php?action=admin-institutions#list" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $catalogStats['institutions'] ?></span><span class="stat-label">Institutions</span></a>
                <a href="index.php?action=admin-programs#list" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $catalogStats['programs'] ?></span><span class="stat-label">Programs</span></a>
                <a href="index.php?action=admin-courses#list" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $catalogStats['courses'] ?></span><span class="stat-label">Courses</span></a>
                <a href="index.php?action=admin-sme-accounts" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $catalogStats['sme_users'] ?></span><span class="stat-label">SME Accounts</span></a>
                <a href="index.php?action=admin-sme-assignments#assignments" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $catalogStats['sme_assignments'] ?></span><span class="stat-label">SME Assignments</span></a>
            </div>
        <?php endif; ?>

        <div style="display:grid; grid-template-columns: 2fr 1fr; gap:20px;">
            <div class="chart-card">
                <h3>Requests by Programme</h3>
                <canvas id="chart-programmes"></canvas>
            </div>
            <div class="chart-card">
                <h3>Overall Status</h3>
                <canvas id="chart-status"></canvas>
            </div>
        </div>

        <script>
        new Chart(document.getElementById('chart-programmes'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_map(fn($p) => $p['program_name'], $programmeStats)) ?>,
                datasets: [
                    { label: 'Registered', data: <?= json_encode(array_map(fn($p) => (int) $p['registered_count'], $programmeStats)) ?>, backgroundColor: '#1b2a4a' },
                    { label: 'Done', data: <?= json_encode(array_map(fn($p) => (int) $p['status_done_count'], $programmeStats)) ?>, backgroundColor: '#2f6f5e' }
                ]
            },
            options: { responsive: true, scales: { x: { ticks: { autoSkip: false, maxRotation: 45, minRotation: 45, font: { size: 10 } } } } }
        });

        new Chart(document.getElementById('chart-status'), {
            type: 'doughnut',
            data: {
                labels: ['Done', 'In Progress'],
                datasets: [{ data: [<?= $statusBreakdown['done'] ?>, <?= $statusBreakdown['in_progress'] ?>], backgroundColor: ['#2f6f5e', '#8a5a00'] }]
            },
            options: { plugins: { legend: { position: 'bottom' } } }
        });
        </script>

        <p style="margin-top:20px;"><a href="index.php?action=committee-overview" class="link-secondary" style="text-align:left;">Go to Credit Transfer Committee →</a></p>

    <?php elseif (currentUser()['role'] === 'sme'): ?>

        <div class="stat-grid">
            <a href="index.php?action=sme-my-mappings" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $smeStats['mapped_by_me'] ?></span><span class="stat-label">My Proposed Mappings</span></a>
            <a href="index.php?action=sme-my-mappings&status=validated" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $smeStats['validated_of_mine'] ?></span><span class="stat-label">Validated by Committee</span></a>
            <a href="index.php?action=sme-history" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= $smeStats['history_count'] ?></span><span class="stat-label">History</span></a>
            <a href="index.php?action=sme-notifications" class="stat-card" style="text-decoration:none; color:inherit;"><span class="stat-value"><?= count($notifications) ?></span><span class="stat-label">Unread Notifications</span></a>
        </div>

        <div class="chart-card" style="max-width:340px;">
            <h3>My Mappings — Validation Status</h3>
            <canvas id="chart-sme"></canvas>
        </div>

        <script>
        new Chart(document.getElementById('chart-sme'), {
            type: 'doughnut',
            data: {
                labels: ['Validated', 'Awaiting Validation'],
                datasets: [{
                    data: [<?= $smeStats['validated_of_mine'] ?>, <?= max($smeStats['mapped_by_me'] - $smeStats['validated_of_mine'], 0) ?>],
                    backgroundColor: ['#2f6f5e', '#8a5a00']
                }]
            },
            options: { plugins: { legend: { position: 'bottom' } } }
        });
        </script>

        <p style="margin-top:10px;"><a href="index.php?action=sme-dashboard" class="link-secondary" style="text-align:left;">Go to pending mappings →</a></p>

    <?php endif; ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
