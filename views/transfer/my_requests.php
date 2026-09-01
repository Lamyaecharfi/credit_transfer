<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container" style="max-width: 850px;">
    <h1>My Transfer Requests </h1>

    <?php if (!empty($_GET['submitted'])): ?>
        <div class="alert-success">Your request has been submitted and is now in progress.</div>
    <?php endif; ?>

    <?php if (empty($requests)): ?>
        <p>You haven't submitted any transfer request yet.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>Target Programme</th>
                    <th>Source Programme</th>
                    <th>Transfer Type</th>
                    <th>Status</th>
                    <th>Subject Registration</th>
                    <th>Submitted</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $req): ?>
                    <tr>
                        <td><a href="index.php?action=my-request-detail&id=<?= $req['id'] ?>"><?= htmlspecialchars($req['target_program_name']) ?></a></td>
                        <td><?= htmlspecialchars($req['source_programme_name']) ?><br><small><?= htmlspecialchars($req['source_institution_name']) ?></small></td>
                        <td><?= htmlspecialchars($req['transfer_type']) ?></td>
                        <td><span class="status-badge status-<?= $req['status'] === 'done' ? 'approved' : 'submitted' ?>"><?= htmlspecialchars(str_replace('_', ' ', $req['status'])) ?></span></td>
                        <td><span class="status-badge status-<?= $req['subject_registration_status'] === 'done' ? 'approved' : 'submitted' ?>"><?= htmlspecialchars($req['subject_registration_status']) ?></span></td>
                        <td><?= htmlspecialchars($req['submitted_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <a href="index.php?action=request" class="link-secondary">Submit a new request</a>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
