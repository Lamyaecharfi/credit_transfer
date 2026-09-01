<?php require __DIR__ . '/../layout/header.php'; ?>
<?php if (currentUser()['role'] === 'admin'): ?>
    <?php require __DIR__ . '/nav.php'; ?>
<?php endif; ?>

<div class="page-container" style="max-width: 1050px;">
    <a href="index.php?action=dashboard" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to dashboard</a>
    <h1>Completed Requests </h1>
    <p style="color: var(--color-text); font-size: 14px;">
        Requests the committee has finished acting on — either fully/partially validated ("done"), or closed out with
        no credit transferable at all ("failed").
    </p>

    <?php if (empty($requests)): ?>
        <p>No completed requests yet.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Programme</th>
                    <th>Status</th>
                    <th>Reviewed By</th>
                    <th>Validated By</th>
                    <th>Submitted On</th>
                    <th>Processed On</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $req): ?>
                    <?php
                        $statusBadgeClass = $req['status'] === 'failed' ? 'rejected' : 'approved';
                        $statusBadgeStyle = $req['status'] === 'failed' ? 'background:#b91c1c; color:#fff; border-color:#b91c1c;' : '';
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($req['first_name'] . ' ' . $req['last_name']) ?><br><small><?= htmlspecialchars($req['student_number']) ?></small></td>
                        <td><?= htmlspecialchars($req['target_program_name']) ?></td>
                        <td><span class="status-badge status-<?= $statusBadgeClass ?>" style="<?= $statusBadgeStyle ?>"><?= htmlspecialchars(str_replace('_', ' ', $req['status'])) ?></span></td>
                        <td>
                            <?php if (!empty($req['reviewed_by'])): ?>
                                <span style="font-size: 13px;"><?= htmlspecialchars($req['reviewed_by']) ?></span>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($req['validated_by_names'])): ?>
                                <span style="font-size: 13px;"><?= htmlspecialchars($req['validated_by_names']) ?></span>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($req['submitted_at'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($req['validated_date'] ?? '—') ?></td>
                        <td><a href="index.php?action=committee-request&id=<?= $req['id'] ?>">View →</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
