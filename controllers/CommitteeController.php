<?php
require_once __DIR__ . '/../models/TransferRequest.php';
require_once __DIR__ . '/../models/TransferSubject.php';
require_once __DIR__ . '/../models/Program.php';
require_once __DIR__ . '/../models/Course.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Document.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/SmeAssignment.php';
require_once __DIR__ . '/../models/CommitteeAssignment.php';
require_once __DIR__ . '/../models/SmeNoMatchConfirmation.php';
require_once __DIR__ . '/../models/SmeMappingDoneConfirmation.php';

class CommitteeController
{
    /**
     * Overview screen: one row per programme with the 3 counters.
     * Admins see every programme. Committee members only see programmes
     * belonging to their assigned department(s) — see
     * CommitteeAssignment::getAccessibleProgramIds(). Programmes with
     * no department assigned yet remain visible to every committee
     * member, so nothing disappears silently for existing data.
     * NOTE: TransferRequest::getProgrammeOverview() only counts requests
     * whose extraction has already been confirmed — see
     * extractionQueue()/extractionReview() below for the step before this.
     */
    public function overview(): void
    {
        requireRole(['admin', 'committee']);
        $programmeStats = TransferRequest::getProgrammeOverview();

        if (currentUser()['role'] === 'committee') {
            $allowedProgramIds = CommitteeAssignment::getAccessibleProgramIds(currentUser()['id']);
            $programmeStats = array_values(array_filter($programmeStats, function ($row) use ($allowedProgramIds) {
                return in_array((int) $row['program_id'], $allowedProgramIds, true);
            }));
        }

        // Surfaced on the overview page so committee members immediately
        // see if anything is waiting for them in the new extraction queue.
        $pendingExtractionCount = count($this->getPendingExtractionForCurrentUser());

        require __DIR__ . '/../views/committee/overview.php';
    }

    /**
     * List of all requests for one target programme. Committee members
     * are refused (403) if this programme isn't in their assigned
     * department (enforced server-side, not just hidden from
     * overview()'s list, so it can't be bypassed by typing the URL).
     * NOTE: TransferRequest::getByProgram() only returns requests whose
     * extraction has already been confirmed by a committee member.
     */
    public function programmeRequests(): void
    {
        requireRole(['admin', 'committee']);
        $programId = (int) ($_GET['program_id'] ?? 0);
        $program = Program::findById($programId);

        if ($program === null) {
            http_response_code(404);
            echo 'Programme not found.';
            return;
        }

        if (currentUser()['role'] === 'committee' && !CommitteeAssignment::committeeHasAccessToProgram(currentUser()['id'], $programId)) {
            http_response_code(403);
            echo 'You are not assigned to the department responsible for this programme.';
            return;
        }

        $requests = TransferRequest::getByProgram($programId);
        require __DIR__ . '/../views/committee/programme_requests.php';
    }

    /**
     * NEW — queue of requests just submitted by students, whose
     * syllabus/grade extraction hasn't been confirmed by a committee
     * member yet. These requests are invisible everywhere else
     * (Overview, SME) until a committee member reviews them here and
     * confirms via extractionReview().
     */
    public function extractionQueue(): void
    {
        requireRole(['admin', 'committee']);
        $allowedProgramIds = currentUser()['role'] === 'committee'
            ? CommitteeAssignment::getAccessibleProgramIds(currentUser()['id'])
            : null;

        $requests = TransferRequest::getPendingExtractionReview($allowedProgramIds);
        require __DIR__ . '/../views/committee/extraction_queue.php';
    }

    /**
     * NEW — split screen: left side shows every subject the algorithm
     * extracted from the student's syllabus/transcript (code, name,
     * grade, credit hours, raw syllabus text), all editable; right side
     * lets the committee open the uploaded document(s) to compare. Only
     * once a committee member clicks "Confirm & Send" does this request
     * become visible in Overview and to the SME(s) of its target
     * programme — see TransferRequest::markExtractionReviewed().
     * Admins can view but (same rule as requestDetail()) only committee
     * members can confirm.
     */
    public function extractionReview(): void
    {
        requireRole(['admin', 'committee']);
        $requestId = (int) ($_GET['id'] ?? 0);
        $message = null;

        $request = TransferRequest::findById($requestId);
        if ($request === null) {
            http_response_code(404);
            echo 'Request not found.';
            return;
        }

        if (currentUser()['role'] === 'committee' && !CommitteeAssignment::committeeHasAccessToProgram(currentUser()['id'], (int) $request['target_program_id'])) {
            http_response_code(403);
            echo 'You are not assigned to the department responsible for this programme.';
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            requireRole(['admin', 'committee']);
            $message = $this->handleExtractionUpdate($requestId, $_POST, currentUser()['id']);
            $request = TransferRequest::findById($requestId);
        }

        $subjects = TransferSubject::getByRequest($requestId);
        $documents = Document::getByRequest($requestId);

        require __DIR__ . '/../views/committee/extraction_review.php';
    }

    /**
     * Saves every row's raw extracted fields, EXCEPT the one row whose
     * "Delete" button was clicked (if any) — that row is removed
     * outright instead of saved. Deletion is unconditional here: this
     * screen runs BEFORE extraction_reviewed_at is set, so the request
     * is invisible to every SME and no mapping activity could possibly
     * exist yet on any of its subjects — nothing to lose. Other rows'
     * edits from the same submission are still saved normally alongside
     * the deletion. If "Confirm & Send" was used (not the plain "Save
     * Changes" one, and no deletion took place this submission), also
     * stamps the request as extraction-reviewed.
     */
        /**
     * Saves every row's raw extracted fields, EXCEPT rows whose "Keep"
     * checkbox was unchecked — those are deleted instead of saved.
     * Mirrors the course-import-review pattern (check/uncheck rows,
     * then one Save action applies everything) rather than an
     * immediate per-row delete click, so nothing is lost by accident
     * before the committee member reviews their full set of edits.
     * The checkbox is keyed by subject id (keep_subject[<id>]), not by
     * row position — an unchecked box simply never appears in $_POST,
     * so a positional array would desync every row after it; keying by
     * id sidesteps that entirely. If "Confirm & Send" was used (not
     * the plain "Save Changes" one), also stamps the request as
     * extraction-reviewed.
     */
    private function handleExtractionUpdate(int $requestId, array $post, int $committeeUserId): array
    {
        $subjectIds = $post['subject_id'] ?? [];
        $subjectCodes = $post['subject_code'] ?? [];
        $subjectNames = $post['subject_name'] ?? [];
        $grades = $post['grade'] ?? [];
        $creditHours = $post['credit_hours'] ?? [];
        $syllabusContents = $post['syllabus_content'] ?? [];
        $keepSubject = $post['keep_subject'] ?? [];

        $deletedCount = 0;

        foreach ($subjectIds as $i => $subjectId) {
            $subjectId = (int) $subjectId;
            if ($subjectId <= 0) {
                continue;
            }

            if (!isset($keepSubject[$subjectId])) {
                TransferSubject::delete($subjectId);
                $deletedCount++;
                continue;
            }

            $creditHoursValue = isset($creditHours[$i]) && $creditHours[$i] !== '' ? (int) $creditHours[$i] : null;
            $gradeValue = isset($grades[$i]) && trim($grades[$i]) !== '' ? trim($grades[$i]) : null;

            TransferSubject::updateExtractedFields(
                $subjectId,
                trim($subjectCodes[$i] ?? ''),
                trim($subjectNames[$i] ?? ''),
                $gradeValue,
                $creditHoursValue,
                $syllabusContents[$i] ?? null
            );
        }

        $deletedSuffix = $deletedCount > 0 ? " ({$deletedCount} subject(s) removed)" : '';

        if (isset($post['confirm_extraction'])) {
            TransferRequest::markExtractionReviewed($requestId, $committeeUserId);
            return [
                'type' => 'success',
                'text' => "Extraction confirmed{$deletedSuffix} — this request is now visible in the Overview and to the SME(s) for this programme.",
            ];
        }

        return [
            'type' => 'success',
            'text' => "Changes saved{$deletedSuffix}. This request is still hidden from Overview/SME — click \"Confirm & Send\" when you are done reviewing.",
        ];
    }

    /**
     * Small helper for the Overview screen's "pending extraction" counter.
     */
    private function getPendingExtractionForCurrentUser(): array
    {
        $allowedProgramIds = currentUser()['role'] === 'committee'
            ? CommitteeAssignment::getAccessibleProgramIds(currentUser()['id'])
            : null;
        return TransferRequest::getPendingExtractionReview($allowedProgramIds);
    }

    /**
     * Detail screen for one request: student info, previous institution info,
     * the 2 side-by-side subject tables, and the committee validation.
     * Admins can VIEW this screen but only committee members can VALIDATE.
     * A committee member is refused (403) if the request's target
     * programme isn't in their assigned department — enforced
     * server-side, same as programmeRequests().
     */
    public function requestDetail(): void
    {
        requireRole(['admin', 'committee']);
        $requestId = (int) ($_GET['id'] ?? 0);
        $message = null;

        $request = TransferRequest::findById($requestId);
        if ($request === null) {
            http_response_code(404);
            echo 'Request not found.';
            return;
        }

        if (currentUser()['role'] === 'committee' && !CommitteeAssignment::committeeHasAccessToProgram(currentUser()['id'], (int) $request['target_program_id'])) {
            http_response_code(403);
            echo 'You are not assigned to the department responsible for this programme.';
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Hard security check: admins cannot validate, only committee can
            requireRole('committee');

            // Clear stale committee notifications for this request
            // BEFORE handling the update — not after. If this ran after
            // handleUpdate(), it would immediately mark as read any
            // BRAND NEW notification handleUpdate() itself just created
            // (e.g. alerting other committee members that a first
            // signature was just given), making it look already-read
            // before anyone ever saw it.
            Notification::markAllReadForRequestAndRole($requestId, 'committee');

            if (isset($_POST['mark_failed'])) {
                $message = $this->handleMarkFailed($requestId, (int) $request['target_program_id']);
            } elseif (isset($_POST['finalize_mapping'])) {
                $message = $this->handleFinalizeMapping($requestId, (int) $request['target_program_id']);
            } else {
                $message = $this->handleUpdate($requestId, $_POST);
            }

            // Refresh after the update so the screen reflects the new state.
            $request = TransferRequest::findById($requestId);
        }

        $subjects = TransferSubject::getByRequest($requestId);
        $subjects = $this->groupSubjectsByEquivalent($subjects);

        $totalTransferred = TransferSubject::getTotalTransferred($requestId);

        // Restrict the course choices to the student's TARGET programme,
        // instead of the entire 476-course catalog.
        $courses = Course::getByProgram((int) $request['target_program_id']);

        // Safety net: if an SME already picked a course that (due to the
        // same course existing under several programmes) isn't part of
        // this exact filtered list, add it back so it's not silently lost.
        $courseIdsInList = array_column($courses, 'id');
        foreach ($subjects as $subject) {
            $existingId = $subject['equivalent_course_id'] ?? null;
            if ($existingId !== null && !in_array((int) $existingId, $courseIdsInList, true)) {
                $extraCourse = Course::findById((int) $existingId);
                if ($extraCourse !== null) {
                    $courses[] = $extraCourse;
                    $courseIdsInList[] = (int) $existingId;
                }
            }
        }

        $allSmesConfirmedNoMatch = SmeNoMatchConfirmation::allConfirmedForProgram($requestId, (int) $request['target_program_id']);
        $allSmeDoneConfirmed = SmeMappingDoneConfirmation::allConfirmedForProgram($requestId, (int) $request['target_program_id']);
        $pendingSubjectCount = TransferSubject::countPendingForRequest($requestId);

        $documents = Document::getByRequest($requestId);

        require __DIR__ . '/../views/committee/request_detail.php';
    }

    /**
     * Filtered, flat list of subjects for one of the 5 clickable
     * committee dashboard stat cards. ?type= one of: awaiting_validation,
     * proposed_by_others, my_proposed, my_verified, validated. Always
     * restricted to this committee member's accessible programmes.
     */
    public function mySubjects(): void
    {
        requireRole('committee');
        $userId = currentUser()['id'];

        $titles = [
            'awaiting_validation' => 'Awaiting Validation',
            'proposed_by_others' => 'Proposed by Other Committee',
            'my_proposed' => 'My Proposed Mappings',
            'my_verified' => 'My Verified Mappings',
            'validated' => 'Validated (2 Committees)',
        ];

        $type = $_GET['type'] ?? 'awaiting_validation';
        if (!array_key_exists($type, $titles)) {
            $type = 'awaiting_validation';
        }

        $allowedProgramIds = CommitteeAssignment::getAccessibleProgramIds($userId);
        $subjects = TransferSubject::getForCommitteeStat($userId, $type, $allowedProgramIds);
        $pageTitle = $titles[$type];

        require __DIR__ . '/../views/committee/my_subjects.php';
    }

    /**
     * Notifications-only page — the destination for the committee
     * dashboard's "Unread Notifications" stat card.
     */
    public function notifications(): void
    {
        requireRole('committee');
        $userId = currentUser()['id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_notification_read'])) {
            Notification::markAsRead((int) $_POST['mark_notification_read'], $userId);
        }

        $notifications = Notification::getUnreadForUser($userId);

        require __DIR__ . '/../views/committee/notifications.php';
    }

    /**
     * Read-only, full history of every transfer request (any status)
     * within this committee member's accessible programmes only — the
     * destination for the committee "History" menu tile. Restricted to
     * their assigned department's programmes (or programmes with no
     * department assigned yet), same rule used everywhere else in the
     * committee area (overview, programmeRequests, extractionQueue...).
     */
    public function history(): void
    {
        requireRole('committee');
        $allowedProgramIds = CommitteeAssignment::getAccessibleProgramIds(currentUser()['id']);
        $requests = TransferRequest::getAll($allowedProgramIds);
        require __DIR__ . '/../views/committee/history.php';
    }

    /**
     * Reorders the subjects so that any subjects sharing the SAME
     * equivalent UNITEN course end up next to each other (e.g. two
     * source subjects both mapped to one UNITEN course), and tags each
     * row with how many subjects share that same mapping — so the
     * committee can immediately see many-to-one groupings in the table.
     */
    private function groupSubjectsByEquivalent(array $subjects): array
    {
        $counts = [];
        $totals = [];
        foreach ($subjects as $subject) {
            $key = $subject['equivalent_course_id'] ?? 'none_' . $subject['id'];
            $counts[$key] = ($counts[$key] ?? 0) + 1;
            $totals[$key] = ($totals[$key] ?? 0) + (int) ($subject['credit_hours_transferred'] ?? 0);
        }

        usort($subjects, function ($a, $b) {
            $aKey = $a['equivalent_course_id'] ?? 999999 + (int) $a['id'];
            $bKey = $b['equivalent_course_id'] ?? 999999 + (int) $b['id'];
            return $aKey <=> $bKey;
        });

        foreach ($subjects as &$subject) {
            $key = $subject['equivalent_course_id'] ?? 'none_' . $subject['id'];
            $subject['group_size'] = $counts[$key];
            $subject['group_total_transferred'] = $totals[$key];
        }
        unset($subject);

        return $subjects;
    }

    /**
     * Handles the big save form: one row per subject (mapping + credit
     * hours + remark), plus the optional "notify_sme" / "validate_subject"
     * button clicks, plus the manual subject_registration_status field.
     * Returns the flash message array shown at the top of the page.
     *
     * IMPORTANT — only an explicit per-row button click ever changes a
     * subject's mapping_status / committee signatures:
     *  - "Notify SME" on a row -> TransferSubject::requestSmeReview():
     *    sets mapping_status to "needs_sme_review". Never a signature.
     *  - "Validate" on a row -> TransferSubject::updateEquivalence():
     *    this is the ONLY path that can set first_confirmed/validated.
     *  - Every other row on the same submission (i.e. the shared
     *    "Save & Review" button was used, or a different row's button
     *    was clicked) is routed to updateMappingFieldsOnly(), which only
     *    saves the mapping/credit-hours/remark fields and leaves
     *    mapping_status and every signature field untouched. This means
     *    simply saving the form never signs off any subject on its own.
     */
    private function handleUpdate(int $requestId, array $post): array
    {
        $committeeUserId = currentUser()['id'];
        $requestInfo = TransferRequest::findById($requestId);
        $studentUserId = $requestInfo['student_user_id'] ?? null;

        $subjectIds = $post['subject_id'] ?? [];
        $equivalentCourseIds = $post['equivalent_course_id'] ?? [];
        $creditHoursTransferred = $post['credit_hours_transferred'] ?? [];
        $subjectRemarks = $post['subject_remarks'] ?? [];

        $blockedSelfConfirm = [];
        $notifySubjectId = (int) ($post['notify_sme'] ?? 0);
        $validateSubjectId = (int) ($post['validate_subject'] ?? 0);

        foreach ($subjectIds as $i => $subjectId) {
            $subjectId = (int) $subjectId;
            $equivalentCourseId = (int) ($equivalentCourseIds[$i] ?? 0);
            $creditHours = $creditHoursTransferred[$i] !== '' ? (int) $creditHoursTransferred[$i] : null;
            $newRemark = trim($subjectRemarks[$i] ?? '');

            $existingSubject = TransferSubject::findById($subjectId);
            if ($existingSubject === null) {
                continue;
            }
            $previousRemark = $existingSubject['remarks'] ?? '';
            $remarkChanged = $newRemark !== '' && $newRemark !== $previousRemark;

            // Case 1: this row's "Notify SME" button was clicked. Route
            // to requestSmeReview() — a "please look again" flag, never
            // a committee signature. The course/credit-hours just chosen
            // on this row ARE saved here now — requestSmeReview() used
            // to silently discard them.
            if ($notifySubjectId > 0 && $subjectId === $notifySubjectId) {
                $remarkToSave = $newRemark !== '' ? $newRemark : ($previousRemark !== '' ? $previousRemark : null);
                TransferSubject::requestSmeReview(
                    $subjectId,
                    $equivalentCourseId > 0 ? $equivalentCourseId : null,
                    $creditHours,
                    $remarkToSave,
                    $committeeUserId
                );
                $this->handleNotifySmeButton($subjectId, $requestId, $remarkToSave);
                continue;
            }

            // Case 2: this row's "Validate" button was clicked. This is
            // the ONLY case that can produce a committee signature.
            if ($validateSubjectId > 0 && $subjectId === $validateSubjectId) {
                // Captured BEFORE the update: a committee member can
                // validate a "needs_sme_review" row directly, bypassing
                // the SME entirely. If that happens, the notification
                // sent to the SME(s) when the review was requested is
                // now stale — nothing else clears it, since the SME
                // never acted. Cleared further below once the outcome
                // is known.
                $wasNeedsSmeReview = ($existingSubject['mapping_status'] ?? '') === 'needs_sme_review';

                $result = TransferSubject::updateEquivalence(
                    $subjectId,
                    $equivalentCourseId > 0 ? $equivalentCourseId : null,
                    $creditHours,
                    $newRemark !== '' ? $newRemark : null,
                    $committeeUserId
                );

                // Committee validated a row that was waiting on the SME
                // — clear the stale "please review" notification for
                // every SME assigned to this subject's course, since
                // the committee resolved it directly and the SME never
                // needs to act on it anymore.
                if ($wasNeedsSmeReview && $equivalentCourseId > 0) {
                    $smeIdsToNotifyClear = SmeAssignment::getSmeUserIdsForCourse($equivalentCourseId);
                    if (!empty($smeIdsToNotifyClear)) {
                        Notification::markAllReadForRequestAndUsers($requestId, $smeIdsToNotifyClear);
                    }
                }

                // First signature given: notify every OTHER committee
                // member in the same department so one of them can give
                // the second, different signature this subject needs.
                if ($result === 'first_confirmed') {
                    $signerName = currentUser()['name'] ?? 'A committee member';
                    Notification::notifyCommitteesForProgram(
                        $requestId,
                        (int) $requestInfo['target_program_id'],
                        "{$signerName} gave the first signature on \"{$existingSubject['subject_name']}\" — needs a second committee member's confirmation to be validated.",
                        $committeeUserId
                    );
                }

                if ($remarkChanged && !empty($existingSubject['mapped_by'])) {
                    Notification::create(
                        (int) $existingSubject['mapped_by'],
                        $requestId,
                        "New committee remark on \"{$existingSubject['subject_name']}\": \"{$newRemark}\""
                    );
                }

                if ($result === 'same_committee_cannot_confirm_twice') {
                    $blockedSelfConfirm[] = $existingSubject['subject_name'];
                }

                // Student is notified the moment THIS subject gets its
                // 2nd, final committee signature (i.e. truly "validated").
                if ($result === 'validated' && $equivalentCourseId > 0 && $studentUserId !== null) {
                    $equivalentCourse = Course::findById($equivalentCourseId);
                    $equivalentName = $equivalentCourse !== null
                        ? (($equivalentCourse['course_code'] ?? '') . ' — ' . $equivalentCourse['name'])
                        : 'a UNITEN course';
                    Notification::create(
                        (int) $studentUserId,
                        $requestId,
                        "Your subject \"{$existingSubject['subject_name']}\" has been transferred as {$equivalentName}" .
                        ($creditHours !== null ? " ({$creditHours} credit hours)." : '.')
                    );
                }
                continue;
            }

            // Case 3 (default): no per-row action button targeted this
            // row — just save the fields, never touch mapping_status or
            // signatures.
                        TransferSubject::updateMappingFieldsOnly(
                $subjectId,
                $equivalentCourseId > 0 ? $equivalentCourseId : null,
                $creditHours,
                $newRemark !== '' ? $newRemark : ($previousRemark !== '' ? $previousRemark : null),
                $committeeUserId
            );
            if ($remarkChanged && !empty($existingSubject['mapped_by'])) {
                Notification::create(
                    (int) $existingSubject['mapped_by'],
                    $requestId,
                    "New committee remark on \"{$existingSubject['subject_name']}\": \"{$newRemark}\""
                );
            }
        }

        // Subject registration remains a manual field.
        TransferRequest::updateSubjectRegistrationStatus($requestId, $post['subject_registration_status'] ?? 'pending');

        // Auto-deduce the overall request status from its subjects.
        $justCompleted = TransferRequest::recomputeStatus($requestId, $committeeUserId);

        if ($justCompleted && $studentUserId !== null) {
            Notification::create(
                (int) $studentUserId,
                $requestId,
                'Your credit transfer request has been fully validated by the committee.'
            );
        }

        if (!empty($blockedSelfConfirm)) {
            return [
                'type' => 'error',
                'text' => 'Not confirmed for: ' . implode(', ', $blockedSelfConfirm) .
                    ' — a DIFFERENT committee member must confirm your own proposal before it becomes validated.',
            ];
        }

        if ($notifySubjectId > 0) {
            return ['type' => 'success', 'text' => 'SME notified — this subject is now marked "needs SME review" and will not count as validated until they respond and you confirm.'];
        }

        if ($validateSubjectId > 0) {
            return ['type' => 'success', 'text' => 'Subject validated.'];
        }

        return ['type' => 'success', 'text' => 'Changes saved. Remarks were sent to the SME where applicable — no subject was signed off (click "Validate" on a row to confirm it).'];
    }

        /**
     * Two-committee verdict, same principle as subject-level signatures:
     * the FIRST committee member to click "Mark as Failed" only
     * PROPOSES it (failed_proposed_by recorded, status untouched) and
     * every other committee member in the department is notified. A
     * DIFFERENT committee member must click it again to actually
     * finalize the request as "failed" — the same person cannot
     * confirm their own proposal.
     */
    private function handleMarkFailed(int $requestId, int $programId): array
    {
        if (!SmeNoMatchConfirmation::allConfirmedForProgram($requestId, $programId)) {
            return ['type' => 'error', 'text' => 'Not every SME assigned to this programme has confirmed "no match" yet.'];
        }

        $committeeUserId = currentUser()['id'];
        $request = TransferRequest::findById($requestId);
        $proposedBy = $request['failed_proposed_by'] ?? null;

        if ($proposedBy === null) {
            TransferRequest::proposeFailed($requestId, $committeeUserId);

            $signerName = currentUser()['name'] ?? 'A committee member';
            Notification::notifyCommitteesForProgram(
                $requestId,
                $programId,
                "{$signerName} found no equivalent course for any subject and proposed marking this request as failed — confirm to finalize.",
                $committeeUserId
            );

            return ['type' => 'success', 'text' => 'Marked as a proposed failure — a different committee member must confirm before this request is finalized as failed.'];
        }

        if ((int) $proposedBy === $committeeUserId) {
            return ['type' => 'error', 'text' => 'A different committee member must confirm — you already proposed this failure yourself.'];
        }

        TransferRequest::markFailed($requestId, $committeeUserId);
        TransferSubject::markAllAsFailed($requestId);

        if (!empty($request['student_user_id'])) {
            Notification::create(
                (int) $request['student_user_id'],
                $requestId,
                'Your credit transfer request could not be matched to any equivalent course and has been marked as failed.'
            );
        }

        return ['type' => 'success', 'text' => 'Request confirmed and marked as failed — the student has been notified.'];
    }

    /**
     * Partial finalize: every SME assigned to this programme has
     * confirmed (via SmeMappingDoneConfirmation) they've finished
     * mapping this request — some subjects transferred, others may
     * never have gotten a proposed mapping at all. Closes out every
     * subject still "pending" as "no_equivalent_found" (see
     * TransferSubject::finalizeUnmappedSubjects()), recomputes the
     * overall request status (now "done" once every subject is either
     * validated or no_equivalent_found), and sends the student a single
     * notification summarising exactly what transferred and what
     * didn't — built directly from the subjects' final statuses rather
     * than guessed from the finalize count alone.
     */
    private function handleFinalizeMapping(int $requestId, int $programId): array
    {
        if (!SmeMappingDoneConfirmation::allConfirmedForProgram($requestId, $programId)) {
            return ['type' => 'error', 'text' => 'Not every SME assigned to this programme has confirmed they are done mapping yet.'];
        }

        $finalizedCount = TransferSubject::finalizeUnmappedSubjects($requestId);
        $committeeUserId = currentUser()['id'];
        TransferRequest::recomputeStatus($requestId, $committeeUserId);

        $request = TransferRequest::findById($requestId);
        if (!empty($request['student_user_id'])) {
            $subjects = TransferSubject::getByRequest($requestId);
            $transferredCount = 0;
            $notTransferredCount = 0;

            foreach ($subjects as $s) {
                if ($s['mapping_status'] === 'validated') {
                    $transferredCount++;
                } elseif ($s['mapping_status'] === 'no_equivalent_found') {
                    $notTransferredCount++;
                }
            }

            $messageText = "Your credit transfer request has been finalized: {$transferredCount} subject(s) transferred, {$notTransferredCount} subject(s) with no equivalent found. See your request page for the full breakdown.";

            Notification::create((int) $request['student_user_id'], $requestId, $messageText);
        }

        return [
            'type' => 'success',
            'text' => $finalizedCount > 0
                ? "{$finalizedCount} subject(s) with no proposed mapping were closed as 'no equivalent found'. The student has been notified of the final result."
                : 'Every subject already had a mapping outcome — nothing left to finalize. The student has been notified of the final result.',
        ];
    }

    /**
     * Sends a notification to the SME(s) responsible for the equivalent
     * course of one subject, flagging that the committee is asking for
     * another look. Fires whenever the "Notify SME" button was used,
     * as long as there's a remark to relay (nothing to flag otherwise).
     */
    private function handleNotifySmeButton(int $subjectId, int $requestId, ?string $remark): void
    {
        if (empty($remark)) {
            return;
        }

        $subject = TransferSubject::findById($subjectId);
        if ($subject === null) {
            return;
        }

        $smeIds = !empty($subject['equivalent_course_id'])
            ? SmeAssignment::getSmeUserIdsForCourse((int) $subject['equivalent_course_id'])
            : [];

        if (empty($smeIds) && !empty($subject['mapped_by'])) {
            $smeIds = [(int) $subject['mapped_by']];
        }

        foreach (array_unique($smeIds) as $smeId) {
            Notification::create(
                (int) $smeId,
                $requestId,
                "Committee remark on \"{$subject['subject_name']}\": \"{$remark}\" — please review and resubmit."
            );
        }
    }
}
