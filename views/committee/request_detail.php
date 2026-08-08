<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="page-container" style="max-width: 1150px;">
    <a href="index.php?action=committee-programme&program_id=<?= $request['target_program_id'] ?>" class="link-secondary" style="text-align:left; display:inline-block; margin-bottom: 10px;">← Back to programme list</a>

    <?php if (!empty($message)): ?>
        <div class="alert-success"><?= htmlspecialchars($message['text']) ?></div>
    <?php endif; ?>

    <h1>Transfer Request #<?= $request['id'] ?></h1>

    <!-- Student information -->
    <h3 style="font-size: 15px;">Student Information</h3>
    <table class="requests-table">
        <tbody>
            <tr><td><strong>Name</strong></td><td><?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?></td>
                <td><strong>Student ID</strong></td><td><?= htmlspecialchars($request['student_number']) ?></td></tr>
            <tr><td><strong>Nationality</strong></td><td><?= htmlspecialchars($request['nationality'] ?? '—') ?></td>
                <td><strong>IC Number</strong></td><td><?= htmlspecialchars($request['ic_number'] ?? '—') ?></td></tr>
            <tr><td><strong>Academic Year</strong></td><td><?= htmlspecialchars($request['academic_year']) ?></td>
                <td><strong>Target Programme</strong></td><td><?= htmlspecialchars($request['target_program_name']) ?></td></tr>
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

    <!-- Uploaded documents -->
    <h3 style="font-size: 15px; margin-top: 24px;">Uploaded Documents</h3>
    <?php if (empty($documents)): ?>
        <p style="font-size: 14px; color: var(--color-text);">No documents found for this request.</p>
    <?php else: ?>
        <div style="display:flex; gap:12px; margin-bottom: 10px;">
            <?php foreach ($documents as $doc): ?>
                <a href="<?= htmlspecialchars($doc['file_path']) ?>" target="_blank"
                   style="display:flex; align-items:center; gap:8px; padding:10px 16px; background:white; border:1px solid var(--color-border); border-radius:8px; text-decoration:none; color:var(--color-primary); font-size:14px; font-weight:600;">
                    📄 <?= htmlspecialchars(ucfirst($doc['document_type'])) ?>
                    <span style="font-weight:400; color: var(--color-text); font-size:12px;">(<?= htmlspecialchars(pathinfo($doc['file_path'], PATHINFO_EXTENSION)) ?>)</span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?action=committee-request&id=<?= $request['id'] ?>">

        <!-- Two side-by-side subject tables -->
        <h3 style="font-size: 15px; margin-top: 24px;">Subjects — Previous Institution vs. Equivalent at UNITEN</h3>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Subject Code</th>
                    <th>Subject Name</th>
                    <th>Grade</th>
                    <th>Credit Hours</th>
                    <th>Mapping Status</th>
                    <th>Equivalent Subject at UNITEN</th>
                    <th>Equivalent Code</th>
                    <th>Equivalent Credit Hours</th>
                    <th>Credit Hours Transferred</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subjects as $i => $subject): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($subject['subject_code']) ?></td>
                        <td>
                            <?php if (!empty($subject['syllabus_content'])): ?>
                                <a href="#" onclick="showSyllabusContent('<?= htmlspecialchars($subject['subject_name'], ENT_QUOTES) ?>', this); return false;"
                                   data-content="<?= htmlspecialchars($subject['syllabus_content'], ENT_QUOTES) ?>">
                                    <?= htmlspecialchars($subject['subject_name']) ?>
                                </a>
                            <?php else: ?>
                                <?= htmlspecialchars($subject['subject_name']) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($subject['grade'] ?? '—') ?></td>
                        <td><?= (int) $subject['credit_hours'] ?></td>
                        <td>
                            <span class="status-badge status-<?= $subject['mapping_status'] === 'validated' ? 'approved' : ($subject['mapping_status'] === 'suggested' ? 'committee_review' : 'submitted') ?>">
                                <?= htmlspecialchars($subject['mapping_status']) ?>
                            </span>
                            <?php if ($subject['mapping_status'] === 'suggested' && !empty($subject['mapped_by_first_name'])): ?>
                                <br><small>by <?= htmlspecialchars($subject['mapped_by_first_name'] . ' ' . $subject['mapped_by_last_name']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <input type="hidden" name="subject_id[]" value="<?= $subject['id'] ?>">
                            <select name="equivalent_course_id[]" class="equivalent-select" onchange="updateEquivalentInfo(this)" style="width:100%; padding:6px; border:1px solid var(--color-border); border-radius:6px;">
                                <option value="">-- No match --</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?= $course['id'] ?>"
                                        data-code="<?= htmlspecialchars($course['course_code'] ?? '') ?>"
                                        data-credits="<?= (int) $course['credits'] ?>"
                                        <?= (int) $subject['equivalent_course_id'] === (int) $course['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars(($course['course_code'] ?? '') . ' — ' . $course['name'] . ' (' . $course['credits'] . ' credits)') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="text" class="equiv-code-display" readonly value="<?= htmlspecialchars($subject['equivalent_course_code'] ?? '') ?>" style="width:90px; background:var(--color-background); border:1px solid var(--color-border); border-radius:6px; padding:6px;"></td>
                        <td><input type="text" class="equiv-credits-display" readonly value="<?= htmlspecialchars((string) ($subject['equivalent_credit_hours'] ?? '')) ?>" style="width:70px; background:var(--color-background); border:1px solid var(--color-border); border-radius:6px; padding:6px;"></td>
                        <td>
                            <input type="number" name="credit_hours_transferred[]" min="0" style="width:80px;"
                                   value="<?= htmlspecialchars((string) ($subject['credit_hours_transferred'] ?? '')) ?>">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p style="text-align:right; font-weight:600; margin-top: 8px;">Total Credit Hours Transferred: <?= $totalTransferred ?></p>

        <script>
        function updateEquivalentInfo(select) {
            const row = select.closest('tr');
            const codeField = row.querySelector('.equiv-code-display');
            const creditsField = row.querySelector('.equiv-credits-display');
            const selectedOption = select.options[select.selectedIndex];

            codeField.value = selectedOption.dataset.code || '';
            creditsField.value = selectedOption.dataset.credits || '';
        }

        // Pre-fill the display columns on page load for already-saved equivalences
        document.querySelectorAll('.equivalent-select').forEach(updateEquivalentInfo);
        </script>

        <!-- Committee decision section -->
        <h3 style="font-size: 15px; margin-top: 30px;">Credit Transfer Committee</h3>
        <table class="requests-table">
            <tbody>
                <tr>
                    <td style="width:20%;"><strong>Status</strong></td>
                    <td style="width:30%;">
                        <select name="status" style="width:100%; padding:8px; border:1px solid var(--color-border); border-radius:6px;">
                            <option value="in_progress" <?= $request['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                            <option value="done" <?= $request['status'] === 'done' ? 'selected' : '' ?>>Done</option>
                        </select>
                    </td>
                    <td style="width:20%;"><strong>Subject Registration</strong></td>
                    <td style="width:30%;">
                        <select name="subject_registration_status" style="width:100%; padding:8px; border:1px solid var(--color-border); border-radius:6px;">
                            <option value="pending" <?= $request['subject_registration_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="done" <?= $request['subject_registration_status'] === 'done' ? 'selected' : '' ?>>Done</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td><strong>Suggested By</strong></td>
                    <td>
                        <select name="suggested_by" style="width:100%; padding:8px; border:1px solid var(--color-border); border-radius:6px;">
                            <option value="">--</option>
                            <?php foreach ($staff as $person): ?>
                                <option value="<?= $person['id'] ?>" <?= (int) $request['suggested_by'] === (int) $person['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($person['first_name'] . ' ' . $person['last_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td><strong>Date</strong></td>
                    <td><input type="date" name="suggested_date" value="<?= htmlspecialchars($request['suggested_date'] ?? '') ?>"></td>
                </tr>
                <tr>
                    <td><strong>Validated By</strong></td>
                    <td>
                        <select name="validated_by" style="width:100%; padding:8px; border:1px solid var(--color-border); border-radius:6px;">
                            <option value="">--</option>
                            <?php foreach ($staff as $person): ?>
                                <option value="<?= $person['id'] ?>" <?= (int) $request['validated_by'] === (int) $person['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($person['first_name'] . ' ' . $person['last_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td><strong>Date</strong></td>
                    <td><input type="date" name="validated_date" value="<?= htmlspecialchars($request['validated_date'] ?? '') ?>"></td>
                </tr>
                <tr>
                    <td><strong>Remarks</strong></td>
                    <td colspan="3">
                        <textarea name="remarks" rows="2" style="width:100%; padding:8px; border:1px solid var(--color-border); border-radius:6px;"><?= htmlspecialchars($request['remarks'] ?? '') ?></textarea>
                    </td>
                </tr>
            </tbody>
        </table>

        <button type="submit" class="btn-primary" style="margin-top: 16px; max-width: 240px;">Save Decision</button>
    </form>
</div>

<!-- Modal showing the full syllabus outline for a subject -->
<div id="syllabus-modal-overlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.4); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:white; max-width:600px; width:90%; max-height:75vh; overflow-y:auto; border-radius:10px; padding:24px;">
        <h3 id="syllabus-modal-title" style="margin-top:0; color: var(--color-primary);"></h3>
        <pre id="syllabus-modal-content" style="white-space:pre-wrap; font-family:inherit; font-size:14px; line-height:1.5;"></pre>
        <button type="button" class="btn-primary" style="max-width:120px; margin-top:16px;" onclick="closeSyllabusModal()">Close</button>
    </div>
</div>

<script>
function showSyllabusContent(title, link) {
    document.getElementById('syllabus-modal-title').textContent = title;
    document.getElementById('syllabus-modal-content').textContent = link.dataset.content;
    document.getElementById('syllabus-modal-overlay').style.display = 'flex';
}
function closeSyllabusModal() {
    document.getElementById('syllabus-modal-overlay').style.display = 'none';
}
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
