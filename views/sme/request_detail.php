<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container" style="max-width: 1100px;">
    <a href="index.php?action=sme-dashboard" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to all requests</a>

    <?php if (!empty($message)): ?>
        <div class="alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message['text']) ?>
        </div>
    <?php endif; ?>

    <h1><?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?></h1>

    <!-- Student & previous institution info -->
    <table class="requests-table">
        <tbody>
            <tr><td><strong>Student ID</strong></td><td><?= htmlspecialchars($request['student_number']) ?></td>
                <td><strong>Target Programme</strong></td><td><?= htmlspecialchars($request['target_program_name']) ?></td></tr>
            <tr><td><strong>Academic Year</strong></td><td><?= htmlspecialchars($request['academic_year']) ?></td>
                <td><strong>Semester</strong></td><td><?= htmlspecialchars($request['semester'] ?? '—') ?></td></tr>
            <tr><td><strong>Previous Institution</strong></td><td><?= htmlspecialchars($request['source_institution_name']) ?></td>
                <td><strong>Previous Programme</strong></td><td><?= htmlspecialchars($request['source_programme_name']) ?></td></tr>
        </tbody>
    </table>

    <!-- Reference panel: the SME's own courses -->
    <h3 style="font-size: 15px; margin-top: 24px;">Your Courses</h3>
    <?php if (empty($myCourses)): ?>
        <p style="font-size:14px;">You have no assigned courses yet.</p>
    <?php else: ?>
        <p style="font-size: 14px;">
            <?php foreach ($myCourses as $c): ?>
                <span class="status-badge status-approved" style="margin-right:6px;"><?= htmlspecialchars(($c['course_code'] ?? '') . ' — ' . $c['name']) ?></span>
            <?php endforeach; ?>
        </p>
    <?php endif; ?>

    <?php
        $hasReviewRequests = false;
        foreach ($subjects as $s) {
            if (($s['mapping_status'] ?? '') === 'needs_sme_review' && in_array((int) $s['equivalent_course_id'], $myCourseIds, true)) {
                $hasReviewRequests = true;
                break;
            }
        }
    ?>
    <?php if ($hasReviewRequests): ?>
        <div class="alert-error">
            The committee has asked you to review one or more of your proposed mappings below — see the "Committee requested review" note on the affected row(s). Click <strong>To Validate</strong> to confirm the mapping as shown, <strong>Cannot Validate</strong> if this specific course isn't the right match, or just add a remark and save to reply without deciding either way.
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?action=sme-request&id=<?= $request['id'] ?>">

        <h3 style="font-size: 15px; margin-top: 24px;">Student's Subjects</h3>
        <p style="font-size: 13px; color: var(--color-text);">Click a subject name to compare its syllabus side-by-side with one of your courses.</p>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Subject Code</th>
                    <th>Subject Name (click to compare)</th>
                    <th>Grade</th>
                    <th>Credit Hours</th>
                    <th>Status</th>
                    <th>Your Mapping</th>
                    <th>Credit Hours Transferred</th>
                    <th>Remark (notifies the committee)</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subjects as $i => $subject): ?>
                    <?php $isMine = in_array((int) $subject['equivalent_course_id'], $myCourseIds, true); ?>
                    <?php $isEditable = empty($subject['equivalent_course_id']) || $isMine; ?>
                    <?php $needsReview = ($subject['mapping_status'] ?? '') === 'needs_sme_review'; ?>
                    <?php $wasRejectedBySme = ($subject['mapping_status'] ?? '') === 'rejected_by_sme'; ?>
                    <tr style="<?= $needsReview ? 'background:#fff4e0;' : '' ?>">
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
                            <?php
                                $statusClass = match ($subject['mapping_status']) {
                                    'validated', 'confirmed_by_sme' => 'approved',
                                    'first_confirmed', 'suggested' => 'committee_review',
                                    'needs_sme_review', 'viewed_by_sme' => 'under_review',
                                    'no_equivalent_found', 'rejected_by_sme' => 'rejected',
                                    default => 'submitted',
                                };
                            ?>
                            <span class="status-badge status-<?= $statusClass ?>">
                                <?= htmlspecialchars(str_replace('_', ' ', $subject['mapping_status'])) ?>
                            </span>
                            <?php if ($needsReview): ?>
                                <br><small style="color:#b45309; font-weight:600;">
                                    Committee requested review
                                    <?php if (!empty($subject['review_requested_by_first_name'])): ?>
                                        (<?= htmlspecialchars($subject['review_requested_by_first_name'] . ' ' . $subject['review_requested_by_last_name']) ?>)
                                    <?php endif; ?>
                                </small>
                            <?php endif; ?>
                            <?php if ($subject['mapping_status'] === 'no_equivalent_found'): ?>
                                <br><small style="color:#991b1b;">Closed by committee — no equivalent course found</small>
                            <?php endif; ?>
                            <?php if ($wasRejectedBySme): ?>
                                <br><small style="color:#991b1b;">You indicated this course isn't the right match — pick a different one below and save, if one exists.</small>
                            <?php endif; ?>
                        </td>

                        <!-- IMPORTANT: every row renders subject_id[], equivalent_course_id[],
                             credit_hours_transferred[] and subject_remarks[] EXACTLY ONCE each,
                             editable or not (hidden inputs carry the existing value when
                             read-only). This keeps all 4 submitted arrays the same length and in
                             the same row order — a row being read-only must never skip a field,
                             or every array after it desyncs by one index on submit. -->
                        <?php if ($isEditable): ?>
                            <td>
                                <input type="hidden" name="subject_id[]" value="<?= $subject['id'] ?>">
                                <select name="equivalent_course_id[]" class="row-course-select" style="width:100%; padding:6px; border:1px solid var(--color-border); border-radius:6px;">
                                    <option value="">-- Not applicable to my courses --</option>
                                    <?php foreach ($myCourses as $c): ?>
                                        <option value="<?= $c['id'] ?>" <?= (int) $subject['equivalent_course_id'] === (int) $c['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars(($c['course_code'] ?? '') . ' — ' . $c['name'] . ' (' . $c['credits'] . ' credits)') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="number" name="credit_hours_transferred[]" min="1" style="width:80px;" value="<?= htmlspecialchars((string) ($subject['credit_hours_transferred'] ?? '')) ?>"></td>
                            <td>
                                <input type="text" name="subject_remarks[]" placeholder="Reply to committee or add a note"
                                       value="<?= htmlspecialchars($subject['remarks'] ?? '') ?>"
                                       style="width:200px; padding:6px; border:1px solid var(--color-border); border-radius:6px;">
                            </td>
                        <?php else: ?>
                            <td>
                                <input type="hidden" name="subject_id[]" value="<?= $subject['id'] ?>">
                                <input type="hidden" name="equivalent_course_id[]" value="<?= (int) ($subject['equivalent_course_id'] ?? 0) ?>">
                                <em style="font-size:13px;"><?= htmlspecialchars(($subject['equivalent_course_code'] ?? '') . ' — ' . $subject['equivalent_course_name']) ?></em>
                                <br><small>Mapped by another SME</small>
                            </td>
                            <td>
                                <input type="hidden" name="credit_hours_transferred[]" value="<?= htmlspecialchars((string) ($subject['credit_hours_transferred'] ?? '')) ?>">
                                <?= htmlspecialchars((string) ($subject['credit_hours_transferred'] ?? '—')) ?>
                            </td>
                            <td>
                                <input type="hidden" name="subject_remarks[]" value="<?= htmlspecialchars($subject['remarks'] ?? '') ?>">
                                <?= htmlspecialchars($subject['remarks'] ?? '—') ?>
                            </td>
                        <?php endif; ?>

                        <!-- Two action buttons, ONLY on rows the committee sent back
                             (needs_sme_review). "To Validate" confirms the mapping shown
                             as-is. "Cannot Validate" tells the committee this specific
                             course doesn't match, WITHOUT closing the subject — status
                             moves to "rejected_by_sme" so the row visibly updates (no
                             longer highlighted as pending review), and stays editable in
                             case a different equivalent exists among this SME's courses.
                             Clicking the shared "Save My Mappings" button never sends
                             either of these fields, so a plain save can't trigger either
                             action by accident. -->
                        <td>
                            <?php if ($needsReview && $isMine): ?>
                                <button type="submit" name="validate_subject" value="<?= $subject['id'] ?>"
                                        class="btn-primary" style="padding:6px 10px; font-size:12px; white-space:nowrap; margin-bottom:4px; width:100%;"
                                        title="Confirms the mapping shown above as-is for the committee.">
                                    To Validate
                                </button>
                                <button type="submit" name="cannot_validate_subject" value="<?= $subject['id'] ?>"
                                        class="btn-secondary" style="padding:6px 10px; font-size:12px; white-space:nowrap; color:#b45309; width:100%;"
                                        title="Tells the committee this specific course isn't the right match. The subject stays open — a different equivalent may still exist.">
                                    Cannot Validate
                                </button>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <button type="submit" class="btn-primary" style="margin-top: 16px; max-width: 240px;">Save My Mappings</button>
    </form>

    <!-- "No equivalent found" confirmation: a SEPARATE form/action from
         the mapping form above, so it can never be mixed up with the
         subject_id[]/equivalent_course_id[]/etc arrays. Disabled once
         this SME has already authored a mapping on this request (that
         would contradict "nothing matches"), and replaced by a
         confirmation message once already submitted (idempotent —
         re-checking it does nothing new). -->
    <?php if (!$hasMappedAnything): ?>
        <div style="margin-top:24px; padding:16px; border:1px solid var(--color-border); border-radius:8px; background:var(--color-background);">
            <?php if ($hasConfirmedNoMatch): ?>
                <p style="font-size:13px; margin:0;">
                    ✅ You've confirmed that none of your assigned courses match any subject on this request.
                    The committee will be notified once every SME assigned to this programme has done the same.
                </p>
            <?php else: ?>
                <form method="POST" action="index.php?action=sme-request&id=<?= $request['id'] ?>">
                    <label style="font-size:13px; display:flex; align-items:flex-start; gap:8px;">
                        <input type="checkbox" name="confirm_no_match" value="1" required style="margin-top:3px;">
                        None of my assigned courses can be mapped to any of this student's subjects.
                    </label>
                    <button type="submit" class="btn-secondary" style="margin-top:10px; font-size:13px;">Confirm No Match</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- "Mapping done" confirmation: separate from the block above and
         NOT mutually exclusive with it or with having mapped something
         — this simply signals "I'm finished with this request, nothing
         more from me", whether that means "I mapped what I could" or
         "I found nothing at all". Once every SME assigned to this
         programme confirms, the committee can finalize any subject
         still left as "pending" as "no equivalent found". -->
    <div style="margin-top:16px; padding:16px; border:1px solid var(--color-border); border-radius:8px; background:var(--color-background);">
        <?php if ($hasConfirmedMappingDone): ?>
            <p style="font-size:13px; margin:0;">
                ✅ You've confirmed you're finished mapping this request. Once every SME assigned to this programme has done the same, the committee will be notified to finalize any subjects still without an equivalent.
            </p>
        <?php else: ?>
            <form method="POST" action="index.php?action=sme-request&id=<?= $request['id'] ?>">
                <label style="font-size:13px; display:flex; align-items:flex-start; gap:8px;">
                    <input type="checkbox" name="confirm_mapping_done" value="1" required style="margin-top:3px;">
                    I've finished mapping this request — nothing left for me to map.
                </label>
                <button type="submit" class="btn-secondary" style="margin-top:10px; font-size:13px;">Confirm Mapping Done</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Split comparison modal: student's subject syllabus (left) vs. SME's own course syllabus (right) -->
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
                <label for="compare-course-select" style="font-size:13px; font-weight:600; margin-bottom:6px;">Compare against:</label>
                <select id="compare-course-select" onchange="updateRightPane()" style="margin-bottom:10px; padding:6px; border:1px solid var(--color-border); border-radius:6px;">
                    <?php foreach ($myCourses as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars(($c['course_code'] ?? '') . ' — ' . $c['name']) ?></option>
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
const MY_COURSES = <?= json_encode(array_map(fn($c) => [
    'id' => $c['id'],
    'label' => ($c['course_code'] ?? '') . ' — ' . $c['name'],
    'syllabus' => $c['syllabus'] ?? 'No syllabus text available for this course.',
], $myCourses)) ?>;

function updateRightPane() {
    const select = document.getElementById('compare-course-select');
    const courseId = select.value;
    const course = MY_COURSES.find(c => String(c.id) === String(courseId));
    document.getElementById('compare-right-content').textContent = course ? course.syllabus : '';
}

function openCompareModal(link) {
    document.getElementById('compare-left-title').textContent = link.dataset.subjectTitle;
    document.getElementById('compare-left-content').textContent = link.dataset.subjectContent;

    // Try to preselect the course currently chosen in this row's mapping dropdown
    const row = link.closest('tr');
    const rowSelect = row.querySelector('.row-course-select');
    const select = document.getElementById('compare-course-select');

    if (rowSelect && rowSelect.value && MY_COURSES.some(c => String(c.id) === rowSelect.value)) {
        select.value = rowSelect.value;
    } else if (MY_COURSES.length > 0) {
        select.value = MY_COURSES[0].id;
    }
    updateRightPane();

    document.getElementById('compare-modal-overlay').style.display = 'flex';
}

function closeCompareModal() {
    document.getElementById('compare-modal-overlay').style.display = 'none';
}
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
