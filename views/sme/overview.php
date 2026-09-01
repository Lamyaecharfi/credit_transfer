<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container" style="max-width: 900px;">

    <h1>Propose Mapping </h1>

    <?php if (empty($programmeStats)): ?>
        <p>No requests currently awaiting mapping for your assigned courses. Check the <a href="index.php?action=sme-history">History</a> page for completed ones.</p>
    <?php else: ?>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>Programme</th>
                    <th>Requests Awaiting Mapping</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($programmeStats as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['program_name']) ?></td>
                        <td><span class="status-badge status-submitted"><?= (int) $p['pending_count'] ?></span></td>
                        <td><a href="index.php?action=sme-programme&program_id=<?= $p['program_id'] ?>">View students →</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>