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
<?php $canValidate = currentUser()['role'] === 'committee'; ?>
<?php $currentCommitteeId = currentUser()['id']; ?>

<div class="page-container" style="max-width: 1550px;">
    <a href="index.php?action=committee-programme&program_id=<?= $request['target_program_id'] ?>" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to programme list</a>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'error' ? 'error' : 'success' ?>"><?= htmlspecialchars($message['text']) ?></div>
    <?php endif; ?>

    <?php if (!$canValidate): ?>
        <div class="alert-error">You are viewing this request as an administrator. Only committee members can validate transfer requests.</div>
    <?php endif; ?>

    <h1>Transfer Request #<?= $request['id'] ?> </h1>

    <!-- Current validation status (read-only, auto-set by the system,
         except "failed" which a committee member sets explicitly via
         the no-equivalent-found flow below) -->
    <?php
        $statusBadgeClass = match ($request['status']) {
            'done' => 'approved',
            'failed' => 'rejected',
            default => 'submitted',
        };
        $statusBadgeStyle = $request['status'] === 'failed' ? 'background:#b91c1c; color:#fff; border-color:#b91c1c;' : '';
    ?>
    <p style="font-size: 14px;">
        <span class="status-badge status-<?= $statusBadgeClass ?>" style="<?= $statusBadgeStyle ?>"><?= htmlspecialchars(str_replace('_', ' ', $request['status'])) ?></span>
        <?php if ($request['status'] === 'failed'): ?>
            — No equivalent course could be found; this request will not be transferred.
        <?php elseif (!empty($request['validated_by'])): ?>
            — Fully validated on <?= htmlspecialchars($request['validated_date']) ?>
        <?php else: ?>
            — Not yet fully validated (needs 2 different committee members per subject)
        <?php endif; ?>
    </p>

    <!-- Student information -->
    <h3 style="font-size: 15px;">Student Information</h3>
    <table class="requests-table">
        <tbody>
            <tr><td><strong>Name</strong></td><td><?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?></td>
                <td><strong>Student ID</strong></td><td><?= htmlspecialchars($request['student_number']) ?></td></tr>
            <tr><td><strong>Nationality</strong></td><td><?= htmlspecialchars($request['nationality'] ?? '—') ?></td>
                <td><strong>IC Number</strong></td><td><?= htmlspecialchars($request['ic_number'] ?? '—') ?></td></tr>
            <tr><td><strong>Academic Year</strong></td><td><?= htmlspecialchars($request['academic_year']) ?></td>
                <td><strong>Semester</strong></td><td><?= htmlspecialchars($request['semester'] ?? '—') ?></td></tr>
            <tr><td><strong>Target Programme</strong></td><td colspan="3"><?= htmlspecialchars($request['target_program_name']) ?></td></tr>
        </tbody>
</table>

    <!-- Previous institution information -->
    <h3 style="font-size: 15px; margin-top: 24px;">Previous Institution Information</h3>
    <table class="requests-table">
        <tbody>
            <tr><td><strong>Institution</strong></td><td><?= htmlspecialchars($request['source_institution_name']) ?></td>
                <td><strong>Programme</strong></td><td><?= htmlspecialchars($request['source_programme_name']) ?></td></tr>
            <tr><td><strong>Level of Studies</strong></td><td><?= htmlspecialchars($request['level_of_studies']) ?></td>
                <td><strong>Year Completed</strong></td><td><?= htmlspecialchars($request['year_completed']) ?></td></tr>
            <tr><td><strong>Transfer Type</strong></td><td colspan="3"><?= htmlspecialchars($request['transfer_type']) ?></td></tr>
        </tbody>
    </table>

        <!-- "No equivalent found" flow (whole request): appears ONLY once
         every SME assigned to this programme has confirmed (on their
         own request-detail screen) that none of their courses match
         ANY subject here. Requires 2 DIFFERENT committee members'
         clicks, same principle as subject-level signatures: the first
         click only proposes (failed_proposed_by recorded), the second
         (different) committee member's click actually finalizes it.
         Mutually distinct from the "Finalize" action below — this is
         for when NOTHING transfers at all. -->
    <?php
        $failedProposedBy = $request['failed_proposed_by'] ?? null;
        $isOwnFailedProposal = $failedProposedBy !== null && (int) $failedProposedBy === $currentCommitteeId;
    ?>
    <?php if ($canValidate && $allSmesConfirmedNoMatch && $request['status'] !== 'failed'): ?>
        <div class="alert-error" style="margin-top: 20px;">
            <?php if ($failedProposedBy === null): ?>
                <p style="margin: 0 0 10px 0;">
                    Every SME assigned to this programme has confirmed that none of their courses match any subject on this request.
                </p>
                <form method="POST" action="index.php?action=committee-request&id=<?= $request['id'] ?>"
                      onsubmit="return confirm('This proposes marking the request as failed. A DIFFERENT committee member will need to confirm before it becomes final. Continue?');">
                    <button type="submit" name="mark_failed" value="1" class="btn-primary" style="background:#b91c1c; border-color:#b91c1c;">
                        No Credit Can Be Transferred — Propose Marking as Failed
                    </button>
                </form>
            <?php elseif ($isOwnFailedProposal): ?>
                <p style="margin: 0;">
                    You proposed marking this request as failed on <?= htmlspecialchars($request['failed_proposed_at']) ?>.
                    A <strong>different</strong> committee member must confirm before it becomes final.
                </p>
            <?php else: ?>
                <p style="margin: 0 0 10px 0;">
                    <?= htmlspecialchars(($request['failed_proposed_by_first_name'] ?? 'A committee member') . ' ' . ($request['failed_proposed_by_last_name'] ?? '')) ?>
                    proposed marking this request as failed. Confirm below to finalize it.
                </p>
                <form method="POST" action="index.php?action=committee-request&id=<?= $request['id'] ?>"
                      onsubmit="return confirm('This CONFIRMS the request as failed and notifies the student. This cannot be undone. Continue?');">
                    <button type="submit" name="mark_failed" value="1" class="btn-primary" style="background:#b91c1c; border-color:#b91c1c;">
                        Confirm — Mark Request as Failed
                    </button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- "Finalize" flow (per-subject): appears once every SME assigned
         to this programme has confirmed they're finished mapping this
         request — some subjects may have transferred, others may
         still have no proposed mapping at all. Closes out those
         remaining "pending" subjects individually as "no equivalent
         found" without failing the whole request. -->
    <?php if ($canValidate && $allSmeDoneConfirmed && $request['status'] === 'in_progress'): ?>
        <div class="alert-error" style="margin-top: 12px; border-color:#b45309; background:#fff7ed;">
            <p style="margin: 0 0 10px 0;">
                Every SME assigned to this programme has confirmed they're finished mapping this request.
                <?php if ($pendingSubjectCount > 0): ?>
                    <?= $pendingSubjectCount ?> subject(s) still have no proposed mapping.
                <?php else: ?>
                    Every subject already has a mapping outcome.
                <?php endif; ?>
            </p>
            <form method="POST" action="index.php?action=committee-request&id=<?= $request['id'] ?>"
                  onsubmit="return confirm('This closes out every unmapped subject as \'no equivalent found\' and notifies the student of the final result. Continue?');">
                <button type="submit" name="finalize_mapping" value="1" class="btn-primary" style="background:#b45309; border-color:#b45309;">
                    Finalize — Close Unmapped Subjects
                </button>
            </form>
        </div>
    <?php endif; ?>

    <div class="detail-layout" style="margin-top: 24px;">
        <div class="detail-main">

            <form method="POST" action="index.php?action=committee-request&id=<?= $request['id'] ?>">

                <!-- Two side-by-side subject tables -->
                <h3 style="font-size: 15px; margin-top: 0;">Subjects — Previous Institution vs. Equivalent at UNITEN</h3>
                <p style="font-size: 13px; color: var(--color-text);">
                    Rows are grouped: subjects mapped to the <strong>same</strong> UNITEN course appear next to each other, with a "Linked ×N" badge.
                    Each subject needs confirmation from <strong>2 different committee members</strong> before it becomes fully "validated".
                    <strong>Saving the form only stores your changes</strong> — it does not sign anything off. Click <strong>✅ Validate</strong> on a row to give it your signature.
                    Clicking <strong>📨 Notify SME</strong> sends the row back for review instead — it will show as "needs sme review" until the SME responds.
                    The document open on the right updates as you scroll — use its tabs to compare against a different uploaded file.
                </p>
                <table class="requests-table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>No</th>
                            <th>Subject Code</th>
                            <th>Subject Name</th>
                            <th>Grade</th>
                            <th>Credit Hours</th>
                            <th>Mapping Status</th>
                            <th>Equivalent Subject at UNITEN</th>
                            <th>Credit Hours Transferred</th>
                            <th>Group Total Transferred</th>
                            <th>Remark &amp; SME notification</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            $lastGroupKey = null;
                            $stripeOn = false;
                        ?>
                        <?php foreach ($subjects as $i => $subject): ?>
                            <?php
                                $groupKey = $subject['equivalent_course_id'] ?? ('none_' . $subject['id']);
                                $isFirstInGroup = $groupKey !== $lastGroupKey;
                                if ($isFirstInGroup) {
                                    $stripeOn = !$stripeOn;
                                    $lastGroupKey = $groupKey;
                                }
                                $isGrouped = $subject['group_size'] > 1;
                                $rowStyle = $isGrouped ? ($stripeOn ? 'background:#eef3fa;' : 'background:#f5f8fc;') : '';

                                $statusClass = match ($subject['mapping_status']) {
                                    'validated' => 'approved',
                                    'first_confirmed', 'suggested' => 'committee_review',
                                    'needs_sme_review' => 'under_review',
                                    'no_equivalent_found', 'rejected_by_sme' => 'rejected',
                                    default => 'submitted',
                                };

                                // This committee member cannot be the 2nd signer of their own 1st signature.
                                $isOwnFirstSignature = !empty($subject['first_committee_id'])
                                    && (int) $subject['first_committee_id'] === $currentCommitteeId
                                    && $subject['mapping_status'] === 'first_confirmed';
                            ?>
                            <tr style="<?= $rowStyle ?>">
                                <?php if ($isFirstInGroup): ?>
                                    <td rowspan="<?= $subject['group_size'] ?>" style="text-align:center; vertical-align:middle; <?= $isGrouped ? 'border-left:4px solid var(--color-primary-light);' : '' ?>">
                                        <?php if ($isGrouped): ?>
                                            <span title="These subjects are mapped to the same UNITEN course" style="font-size:20px;">🔗</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($subject['subject_code']) ?></td>
                                <td>
                                    <?php if (!empty($subject['syllabus_content'])): ?>
                                        <a href="#" class="compare-link"
                                           data-subject-title="<?= htmlspecialchars($subject['subject_name'], ENT_QUOTES) ?>"
                                           data-subject-content="<?= htmlspecialchars($subject['syllabus_content'], ENT_QUOTES) ?>"
                                           onclick="openCompareModal(this); return false;">
                                            <?= htmlspecialchars($subject['subject_name']) ?>
                                        </a>
                                    <?php else: ?>
                                        <?= htmlspecialchars($subject['subject_name']) ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($subject['grade'] ?? '—') ?></td>
                                <td><?= (int) $subject['credit_hours'] ?></td>
                                <td>
                                    <span class="status-badge status-<?= $statusClass ?>">
                                        <?= htmlspecialchars(str_replace('_', ' ', $subject['mapping_status'])) ?>
                                    </span>
                                    <?php if ($subject['mapping_status'] === 'suggested' && !empty($subject['mapped_by_first_name'])): ?>
                                        <br><small>by <?= htmlspecialchars($subject['mapped_by_first_name'] . ' ' . $subject['mapped_by_last_name']) ?> (SME)</small>
                                    <?php endif; ?>
                                    <?php if ($subject['mapping_status'] === 'needs_sme_review'): ?>
                                        <br><small style="color:#b45309;">
                                            Waiting on SME
                                            <?php if (!empty($subject['review_requested_by_first_name'])): ?>
                                                — requested by <?= htmlspecialchars($subject['review_requested_by_first_name'] . ' ' . $subject['review_requested_by_last_name']) ?>
                                            <?php endif; ?>
                                        </small>
                                    <?php endif; ?>
                                    <?php if ($subject['mapping_status'] === 'no_equivalent_found'): ?>
                                        <br><small style="color:#991b1b;">Closed — no equivalent course found</small>
                                    <?php endif; ?>
                                    <?php if ($subject['mapping_status'] === 'rejected_by_sme'): ?>
                                        <br><small style="color:#991b1b;">SME did not confirm this specific mapping — a different equivalent may exist</small>
                                    <?php endif; ?>
                                    <?php if (!empty($subject['first_committee_first_name'])): ?>
                                        <br><small>1st: <?= htmlspecialchars($subject['first_committee_first_name'] . ' ' . $subject['first_committee_last_name']) ?></small>
                                    <?php endif; ?>
                                    <?php if (!empty($subject['second_committee_first_name'])): ?>
                                        <br><small>2nd: <?= htmlspecialchars($subject['second_committee_first_name'] . ' ' . $subject['second_committee_last_name']) ?></small>
                                    <?php endif; ?>
                                    <?php if ($isOwnFirstSignature): ?>
                                        <br><small style="color:#b45309;">Waiting on a <em>different</em> committee member</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <input type="hidden" name="subject_id[]" value="<?= $subject['id'] ?>">
                                    <select name="equivalent_course_id[]" class="row-course-select" style="width:100%; padding:6px; border:1px solid var(--color-border); border-radius:6px;" <?= $canValidate ? '' : 'disabled' ?>>
                                        <option value="">-- No match --</option>
                                        <?php foreach ($courses as $course): ?>
                                            <option value="<?= $course['id'] ?>" <?= (int) $subject['equivalent_course_id'] === (int) $course['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars(($course['course_code'] ?? '') . ' — ' . $course['name'] . ' (' . $course['credits'] . ' credits)') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (!empty($subject['mapped_by_first_name'])): ?>
                                        <?php $proposerLabel = $subject['mapped_by_role'] === 'committee' ? 'Committee' : 'SME'; ?>
                                        <br><small style="color: var(--color-text);">Originally proposed by <?= $proposerLabel ?>: <?= htmlspecialchars($subject['mapped_by_first_name'] . ' ' . $subject['mapped_by_last_name']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <input type="number" name="credit_hours_transferred[]" min="0" style="width:80px;" class="credit-hours-input" data-group="<?= htmlspecialchars((string) $groupKey) ?>"
                                           value="<?= htmlspecialchars((string) ($subject['credit_hours_transferred'] ?? '')) ?>"
                                           <?= $canValidate ? '' : 'disabled' ?>>
                                </td>
                                <?php if ($isFirstInGroup): ?>
                                    <td rowspan="<?= $subject['group_size'] ?>" style="text-align:center; vertical-align:middle; font-weight:700; background:var(--color-background);">
                                        <?php if ($isGrouped): ?>
                                            <span class="group-total-value" data-group="<?= htmlspecialchars((string) $groupKey) ?>"><?= (int) $subject['group_total_transferred'] ?></span>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                                <td>
                                    <input type="text" name="subject_remarks[]" placeholder="Optional remark for this subject's SME"
                                           value="<?= htmlspecialchars($subject['remarks'] ?? '') ?>"
                                           style="width:180px; padding:6px; border:1px solid var(--color-border); border-radius:6px;" <?= $canValidate ? '' : 'disabled' ?>>
                                    <?php if ($canValidate): ?>
                                        <br>
                                        <button type="submit" name="validate_subject" value="<?= $subject['id'] ?>"
                                                class="btn-primary" style="margin-top:6px; font-size:12px; padding:4px 8px; width:auto;"
                                                onclick="return confirmValidate(this)"
                                                title="Signs off this row: first committee signature, or the final second signature if a different committee member already signed.">
                                            ✅ Validate
                                        </button>
                                        <button type="submit" name="notify_sme" value="<?= $subject['id'] ?>"
                                                class="btn-secondary" style="margin-top:6px; font-size:12px; padding:4px 8px;"
                                                onclick="return confirmNotifySme(this)"
                                                title="Sends this row back to the SME for review — does not count as a committee signature. Only sends if you've written a remark.">
                                            📨 Notify SME
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p style="text-align:right; font-weight:600; margin-top: 8px;">Total Credit Hours Transferred: <?= $totalTransferred ?></p>

                <!-- Committee validation section: status/validator/date are now
                     fully automatic (set on save), only Subject Registration
                     remains a manual choice -->
                <h3 style="font-size: 15px; margin-top: 30px;">Credit Transfer Committee</h3>
                <table class="requests-table">
                    <tbody>
                        <tr>
                            <td style="width:30%;"><strong>Subject Registration</strong></td>
                            <td style="width:70%;">
                                <select name="subject_registration_status" style="width:100%; padding:8px; border:1px solid var(--color-border); border-radius:6px;" <?= $canValidate ? '' : 'disabled' ?>>
                                    <option value="pending" <?= $request['subject_registration_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="done" <?= $request['subject_registration_status'] === 'done' ? 'selected' : '' ?>>Done</option>
                                </select>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <?php if ($canValidate): ?>
                    <p style="font-size: 13px; color: var(--color-text); margin-top: 8px;">
                        Saving this form only stores your edits (mapping, credit hours, remarks) — it never signs anything off by itself.
                        Click <strong>Validate</strong> on a specific row to sign it: a subject with no prior committee reviewer becomes
                        "first confirmed" by you; one already first-confirmed by a <em>different</em> committee member becomes fully
                        "validated". Click <strong>Notify SME</strong> instead to send a row back for review without signing it.
                        The overall request is set to "Done" automatically once every subject is validated.
                    </p>
                    <button type="submit" class="btn-primary" style="margin-top: 16px; max-width: 240px;">Save &amp; Review</button>
                <?php else: ?>
                    <p style="font-size: 13px; color: var(--color-text); margin-top: 8px;">
                        Validation is restricted to committee accounts.
                    </p>
                <?php endif; ?>
            </form>
        </div>

        <!-- Side panel: shows the raw uploaded document (PDF/image) next to
             the subjects table, opened automatically on load so the
             committee can compare what was extracted against the original
             file without ever needing to scroll back up. Sticky, so it
             stays visible while scrolling through the table. -->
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

<!-- Split comparison modal: student's subject syllabus (left) vs. any UNITEN course of this programme (right) -->
<div id="compare-modal-overlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.4); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:white; max-width:1000px; width:95%; max-height:82vh; border-radius:10px; padding:24px; display:flex; flex-direction:column;">
        <div style="display:flex; gap:20px; overflow:hidden; flex:1;">
            <div style="flex:1; min-width:0; display:flex; flex-direction:column;">
                <h3 id="compare-left-title" style="margin-top:0; color: var(--color-primary); font-size:15px;"></h3>
                <div style="overflow-y:auto; border:1px solid var(--color-border); border-radius:8px; padding:14px; flex:1; background:var(--color-background);">
                    <pre id="compare-left-content" style="white-space:pre-wrap; font-family:inherit; font-size:13px; line-height:1.5; margin:0;"></pre>
                </div>
            </div>
            <div style="width:1px; background:var(--color-border);"></div>
            <div style="flex:1; min-width:0; display:flex; flex-direction:column;">
                <label for="compare-course-select" style="font-size:13px; font-weight:600; margin-bottom:6px;">Compare against (any course of this programme):</label>
                <select id="compare-course-select" onchange="updateRightPane()" style="margin-bottom:10px; padding:6px; border:1px solid var(--color-border); border-radius:6px;">
                    <?php foreach ($courses as $course): ?>
                        <option value="<?= $course['id'] ?>"><?= htmlspecialchars(($course['course_code'] ?? '') . ' — ' . $course['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div style="overflow-y:auto; border:1px solid var(--color-border); border-radius:8px; padding:14px; flex:1; background:var(--color-background);">
                    <pre id="compare-right-content" style="white-space:pre-wrap; font-family:inherit; font-size:13px; line-height:1.5; margin:0;"></pre>
                </div>
            </div>
        </div>
        <button type="button" class="btn-primary" style="max-width:120px; margin-top:16px;" onclick="closeCompareModal()">Close</button>
    </div>
</div>

<script>
// Live-updating group totals: when any credit-hours field of a
// linked group changes, recompute and display the shared sum
function recalcGroupTotals() {
    const totals = {};
    document.querySelectorAll('.credit-hours-input').forEach(input => {
        const group = input.dataset.group;
        const value = parseInt(input.value, 10) || 0;
        totals[group] = (totals[group] || 0) + value;
    });
    document.querySelectorAll('.group-total-value').forEach(span => {
        const group = span.dataset.group;
        span.textContent = totals[group] || 0;
    });
}
document.querySelectorAll('.credit-hours-input').forEach(input => {
    input.addEventListener('input', recalcGroupTotals);
});

// "Notify SME" only makes sense once a remark has been written —
// the button is for flagging uncertainty, not a blanket ping.
function confirmNotifySme(btn) {
    const row = btn.closest('tr');
    const remarkInput = row.querySelector('input[name="subject_remarks[]"]');
    if (!remarkInput || remarkInput.value.trim() === '') {
        alert("Ajoutez d'abord une remarque : ce bouton sert à signaler un doute au SME, pas à notifier systématiquement.");
        return false;
    }
    return true;
}

// "Validate" requires a course to actually be selected in this
// row's dropdown — signing off an empty mapping makes no sense.
function confirmValidate(btn) {
    const row = btn.closest('tr');
    const select = row.querySelector('select[name="equivalent_course_id[]"]');
    if (!select || select.value === '') {
        alert('Sélectionnez un cours équivalent avant de valider cette matière.');
        return false;
    }
    return true;
}

const PROGRAMME_COURSES = <?= json_encode(array_map(fn($c) => [
    'id' => $c['id'],
    'label' => ($c['course_code'] ?? '') . ' — ' . $c['name'],
    'syllabus' => $c['syllabus'] ?? 'No syllabus text available for this course.',
], $courses)) ?>;

function updateRightPane() {
    const select = document.getElementById('compare-course-select');
    const courseId = select.value;
    const course = PROGRAMME_COURSES.find(c => String(c.id) === String(courseId));
    document.getElementById('compare-right-content').textContent = course ? course.syllabus : '';
}

function openCompareModal(link) {
    document.getElementById('compare-left-title').textContent = link.dataset.subjectTitle;
    document.getElementById('compare-left-content').textContent = link.dataset.subjectContent;

    // Try to preselect the course currently chosen in this row's mapping dropdown
    const row = link.closest('tr');
    const rowSelect = row.querySelector('.row-course-select');
    const select = document.getElementById('compare-course-select');

    if (rowSelect && rowSelect.value && PROGRAMME_COURSES.some(c => String(c.id) === rowSelect.value)) {
        select.value = rowSelect.value;
    } else if (PROGRAMME_COURSES.length > 0) {
        select.value = PROGRAMME_COURSES[0].id;
    }
    updateRightPane();

    document.getElementById('compare-modal-overlay').style.display = 'flex';
}

function closeCompareModal() {
    document.getElementById('compare-modal-overlay').style.display = 'none';
}

// ---- Document side panel (raw uploaded file, viewed next to the
// subjects table so the committee can compare them) ----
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
