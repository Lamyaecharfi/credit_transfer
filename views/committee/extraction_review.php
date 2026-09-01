<?php require __DIR__ . '/../layout/header.php'; ?>
<style>
.detail-layout {
    display: flex;
    gap: 24px;
    align-items: flex-start;
}
.detail-main {
    flex: 1;
    min-width: 0;
}
.document-panel {
    display: none;
    flex-direction: column;
    width: 460px;
    flex-shrink: 0;
    position: sticky;
    top: 20px;
    max-height: calc(100vh - 40px);
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}
.document-panel.visible {
    display: flex;
}
.document-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    border-bottom: 1px solid var(--color-border);
}
.document-panel-tabs {
    display: flex;
    gap: 6px;
    padding: 10px 16px;
    border-bottom: 1px solid var(--color-border);
    flex-wrap: wrap;
}
.doc-tab-btn {
    padding: 6px 12px;
    border: 1px solid var(--color-border);
    border-radius: 20px;
    background: var(--color-background);
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    color: var(--color-text);
}
.doc-tab-btn.active {
    background: var(--color-primary);
    color: white;
    border-color: var(--color-primary);
}
.document-panel-body {
    flex: 1;
    overflow: auto;
    background: #525659;
}
.document-panel-body iframe,
.document-panel-body img {
    width: 100%;
    height: 100%;
    min-height: 500px;
    border: none;
    display: block;
}
.document-panel-body img {
    object-fit: contain;
    background: #525659;
}
.document-panel-close {
    background: none;
    border: none;
    font-size: 18px;
    cursor: pointer;
    color: var(--color-text);
}
.document-panel-toggle-fixed {
    position: fixed;
    right: 24px;
    bottom: 24px;
    background: var(--color-primary);
    color: white;
    border: none;
    border-radius: 30px;
    padding: 12px 20px;
    font-size: 13px;
    font-weight: 600;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2);
    cursor: pointer;
    z-index: 500;
}
.subject-row-removing td {
    opacity: 0.45;
    text-decoration: line-through;
}
@media (max-width: 1100px) {
    .detail-layout {
        flex-direction: column;
    }
    .document-panel {
        position: relative;
        top: 0;
        width: 100%;
        max-height: 70vh;
    }
}
</style>
<?php $canConfirm = in_array(currentUser()['role'], ['admin', 'committee'], true); ?>

<div class="page-container" style="max-width: 1550px;">
    <a href="index.php?action=committee-extraction-queue" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to extraction queue</a>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'error' ? 'error' : 'success' ?>"><?= htmlspecialchars($message['text']) ?></div>
    <?php endif; ?>

    <?php if (!$canConfirm): ?>
        <div class="alert-error">You are viewing this request as an administrator. Only committee members can confirm the extraction.</div>
    <?php endif; ?>

    <h1>Extraction Review — Request #<?= $request['id'] ?></h1>

    <p style="font-size: 14px;">
        <?php if (!empty($request['extraction_reviewed_at'])): ?>
            <span class="status-badge status-approved">confirmed</span>
            — Extraction confirmed on <?= htmlspecialchars($request['extraction_reviewed_at']) ?>
            <?php if (!empty($request['extraction_reviewed_by_first_name'])): ?>
                by <?= htmlspecialchars($request['extraction_reviewed_by_first_name'] . ' ' . $request['extraction_reviewed_by_last_name']) ?>
            <?php endif; ?>
            — this request is visible in Overview and to the SME. You can still correct fields below if needed.
        <?php else: ?>
            <span class="status-badge status-submitted">not yet confirmed</span>
            — Hidden from Overview and from every SME until confirmed.
        <?php endif; ?>
    </p>

    <table class="requests-table" style="margin-bottom: 12px;">
        <tbody>
            <tr>
                <td><strong>Student</strong></td>
                <td><?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?> (<?= htmlspecialchars($request['student_number']) ?>)</td>
                <td><strong>Target Programme</strong></td>
                <td><?= htmlspecialchars($request['target_program_name']) ?></td>
            </tr>
            <tr>
                <td><strong>Academic Year</strong></td>
                <td><?= htmlspecialchars($request['academic_year']) ?></td>
                <td><strong>Semester</strong></td>
                <td><?= htmlspecialchars($request['semester'] ?? '—') ?></td>
            </tr>
            <tr>
                <td><strong>Previous Institution</strong></td>
                <td><?= htmlspecialchars($request['source_institution_name']) ?></td>
                <td><strong>Previous Programme</strong></td>
                <td><?= htmlspecialchars($request['source_programme_name']) ?></td>
            </tr>
        </tbody>
    </table>

    <div class="detail-layout">
        <div class="detail-main">

            <form method="POST" action="index.php?action=committee-extraction-review&id=<?= $request['id'] ?>">

                <h3 style="font-size: 15px; margin-top: 0;">Subjects Extracted by the Algorithm</h3>
                <p style="font-size: 13px; color: var(--color-text);">
                    Compare each row against the document open on the right. Fix any code, name, grade, credit hours, or
                    syllabus text the algorithm got wrong <strong>before</strong> sending this to the SME — equivalence
                    mapping only starts after you confirm. Uncheck <strong>Keep</strong> on any subject that was never
                    really transferable (mis-extracted, or a module this institution doesn't offer for transfer) — it
                    will be removed from the request when you save.
                </p>

                <table class="requests-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Subject Code</th>
                            <th>Subject Name</th>
                            <th>Grade</th>
                            <th>Credit Hours</th>
                            <th>Extracted Syllabus Text</th>
                            <th>Keep</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subjects as $i => $subject): ?>
                            <tr id="subject-row-<?= $subject['id'] ?>">
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <input type="hidden" name="subject_id[]" value="<?= $subject['id'] ?>">
                                    <input type="text" name="subject_code[]" value="<?= htmlspecialchars($subject['subject_code']) ?>"
                                           style="width:110px; padding:6px; border:1px solid var(--color-border); border-radius:6px;" <?= $canConfirm ? '' : 'disabled' ?>>
                                </td>
                                <td>
                                    <input type="text" name="subject_name[]" value="<?= htmlspecialchars($subject['subject_name']) ?>"
                                           style="width:100%; min-width:180px; padding:6px; border:1px solid var(--color-border); border-radius:6px;" <?= $canConfirm ? '' : 'disabled' ?>>
                                </td>
                                <td>
                                    <input type="text" name="grade[]" value="<?= htmlspecialchars($subject['grade'] ?? '') ?>"
                                           style="width:70px; padding:6px; border:1px solid var(--color-border); border-radius:6px;" <?= $canConfirm ? '' : 'disabled' ?>>
                                </td>
                                <td>
                                    <input type="number" name="credit_hours[]" min="0" value="<?= htmlspecialchars((string) $subject['credit_hours']) ?>"
                                           style="width:80px; padding:6px; border:1px solid var(--color-border); border-radius:6px;" <?= $canConfirm ? '' : 'disabled' ?>>
                                </td>
                                <td>
                                    <textarea name="syllabus_content[]" rows="3"
                                              style="width:100%; min-width:220px; padding:6px; border:1px solid var(--color-border); border-radius:6px; font-family:inherit; font-size:13px;"
                                              <?= $canConfirm ? '' : 'disabled' ?>><?= htmlspecialchars($subject['syllabus_content'] ?? '') ?></textarea>
                                </td>
                                <td style="text-align:center;">
                                    <input type="checkbox" name="keep_subject[<?= $subject['id'] ?>]" value="1" checked
                                           onchange="toggleSubjectRowState(this, <?= $subject['id'] ?>)"
                                           <?= $canConfirm ? '' : 'disabled' ?>>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if ($canConfirm): ?>
                    <div style="display:flex; gap:12px; margin-top: 20px;">
                        <button type="submit" name="save_only" value="1" class="btn-secondary" style="width:auto; padding:12px 20px;">
                            Save Changes
                        </button>
                        <button type="submit" name="confirm_extraction" value="1" class="btn-primary" style="width:auto; padding:12px 24px;"
                                onclick="return confirm('Confirmer l\'extraction ? La demande deviendra visible dans Overview et pour le SME.');">
                            ✅ Confirm &amp; Send to Overview / SME
                        </button>
                    </div>
                <?php else: ?>
                    <p style="font-size: 13px; color: var(--color-text); margin-top: 8px;">
                        Confirming the extraction is restricted to committee accounts.
                    </p>
                <?php endif; ?>
            </form>
        </div>

        <!-- Side panel: raw uploaded document. Closed by default — only
             opens when the "Hide/Show Document" button is clicked, so it
             doesn't reappear every time the form is saved/reloaded. -->
        <div class="document-panel" id="document-panel">
            <div class="document-panel-header">
                <strong id="document-panel-title" style="font-size:14px;">Document</strong>
                <button type="button" class="document-panel-close" onclick="closeDocumentPanel()" title="Close">✕</button>
            </div>
            <?php if (!empty($documents)): ?>
                <div class="document-panel-tabs">
                    <?php foreach ($documents as $doc): ?>
                        <button type="button" class="doc-tab-btn" data-doc-id="<?= $doc['id'] ?>" onclick="openDocument(<?= $doc['id'] ?>)">
                            <?= htmlspecialchars(ucfirst($doc['document_type'])) ?>
                        </button>
                    <?php endforeach; ?>
                    <a id="document-panel-newtab" href="#" target="_blank" style="margin-left:auto; font-size:12px; align-self:center; color: var(--color-primary-light);">Open in new tab ↗</a>
                </div>
            <?php endif; ?>
            <div class="document-panel-body" id="document-panel-body"></div>
        </div>
    </div>

    <?php if (!empty($documents)): ?>
        <button type="button" class="document-panel-toggle-fixed" id="document-panel-toggle-btn" onclick="toggleDocumentPanel()">📄 Hide/Show Document</button>
    <?php endif; ?>
</div>

<script>
// Visually strike through a row when its "Keep" checkbox is unchecked,
// so it's obvious BEFORE saving which subjects will be removed.
function toggleSubjectRowState(checkbox, subjectId) {
    const row = document.getElementById('subject-row-' + subjectId);
    if (!row) {
        return;
    }
    row.classList.toggle('subject-row-removing', !checkbox.checked);
}

// ---- Document side panel (raw uploaded file, viewed next to the
// extracted-fields table so the committee can compare them) ----
const REQUEST_DOCUMENTS = <?= json_encode(array_map(fn($d) => [
    'id' => (int) $d['id'],
    'type' => $d['document_type'],
    'path' => $d['file_path'],
    'ext' => strtolower(pathinfo($d['file_path'], PATHINFO_EXTENSION)),
], $documents)) ?>;

function renderDocumentBody(doc) {
    const body = document.getElementById('document-panel-body');
    const newTabLink = document.getElementById('document-panel-newtab');
    if (!doc) {
        body.innerHTML = '<p style="color:white; padding:20px; font-size:13px;">No document.</p>';
        return;
    }
    if (newTabLink) {
        newTabLink.href = doc.path;
    }
    const imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (doc.ext === 'pdf') {
        body.innerHTML = '<iframe src="' + doc.path + '"></iframe>';
    } else if (imageExts.includes(doc.ext)) {
        body.innerHTML = '<img src="' + doc.path + '" alt="' + doc.type + '">';
    } else {
        body.innerHTML = '<p style="color:white; padding:20px; font-size:13px;">Preview not available for this file type. <a href="' + doc.path + '" target="_blank" style="color:#9fd3ff;">Open in a new tab</a>.</p>';
    }
}

function openDocument(docId) {
    const doc = REQUEST_DOCUMENTS.find(d => d.id === docId);
    document.getElementById('document-panel').classList.add('visible');
    document.getElementById('document-panel-title').textContent = doc
        ? (doc.type.charAt(0).toUpperCase() + doc.type.slice(1))
        : 'Document';
    document.querySelectorAll('.doc-tab-btn').forEach(btn => {
        btn.classList.toggle('active', Number(btn.dataset.docId) === docId);
    });
    renderDocumentBody(doc);
}

function closeDocumentPanel() {
    document.getElementById('document-panel').classList.remove('visible');
}

function toggleDocumentPanel() {
    const panel = document.getElementById('document-panel');
    if (panel.classList.contains('visible')) {
        closeDocumentPanel();
    } else if (REQUEST_DOCUMENTS.length > 0) {
        openDocument(REQUEST_DOCUMENTS[0].id);
    }
}
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
