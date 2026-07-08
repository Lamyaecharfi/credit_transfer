<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container" style="max-width: 950px;">
    <h1>My Transfer Requests</h1>

    <?php if (!empty($_GET['submitted'])): ?>
        <div class="alert-success">Your request has been submitted.</div>
    <?php endif; ?>

    <?php if (empty($requests)): ?>
        <p>You haven't submitted any transfer request yet.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>Source (yours)</th>
                    <th>Target</th>
                    <th>Type</th>
                    <th>Grade</th>
                    <th>Credits</th>
                    <th>AI Score</th>
                    <th>Status</th>
                    <th>Submitted</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $req): ?>
                    <?php $notes = $req['ai_notes'] ? json_decode($req['ai_notes'], true) : null; ?>
                    <tr>
                        <td><?= htmlspecialchars($req['source_course_name'] ?? 'N/A') ?><br><small><?= htmlspecialchars($req['source_institution_name'] ?? '') ?></small></td>
                        <td><?= htmlspecialchars($req['target_course_name']) ?><br><small><?= htmlspecialchars($req['target_institution_name']) ?></small></td>
                        <td><?= htmlspecialchars($req['transfer_type']) ?></td>
                        <td>
                            <?php if ($req['grade_obtained'] !== null): ?>
                                <?= htmlspecialchars($req['grade_obtained']) ?>
                            <?php else: ?>
                                <em>pending review</em>
                                <?php if (!empty($req['detected_grades'])): ?>
                                    <br><small>Detected: <?= htmlspecialchars(implode(', ', json_decode($req['detected_grades'], true))) ?></small>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars((string) $req['credits_converted']) ?></td>
                        <td>
                            <?php if ($req['similarity_score'] !== null): ?>
                                <?= htmlspecialchars((string) $req['similarity_score']) ?>%
                                <?php if (!empty($notes['recommendation'])): ?>
                                    <br><small><?= htmlspecialchars($notes['recommendation']) ?></small>
                                <?php endif; ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><span class="status-badge status-<?= htmlspecialchars($req['status']) ?>"><?= htmlspecialchars(str_replace('_', ' ', $req['status'])) ?></span></td>
                        <td><?= htmlspecialchars($req['submitted_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <a href="index.php?action=request" class="link-secondary">Submit a new request</a>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
