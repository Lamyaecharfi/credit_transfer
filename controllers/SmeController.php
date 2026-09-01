<?php
require_once __DIR__ . '/../models/TransferRequest.php';
require_once __DIR__ . '/../models/TransferSubject.php';
require_once __DIR__ . '/../models/SmeAssignment.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/Program.php';
require_once __DIR__ . '/../models/SmeNoMatchConfirmation.php';
require_once __DIR__ . '/../models/SmeMappingDoneConfirmation.php';

class SmeController
{
    /**
     * Overview: one row per programme (only programmes this SME has a
     * course in), with a count of requests still awaiting mapping in
     * that programme. Clicking a programme drills down into
     * programmeRequests() for the actual student list.
     */
    public function overview(): void
    {
        requireRole('sme');
        $userId = currentUser()['id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_notification_read'])) {
            Notification::markAsRead((int) $_POST['mark_notification_read'], $userId);
        }

        $allRequests = TransferRequest::getAllForSme($userId);
        $pendingRequests = array_filter($allRequests, function ($r) {
            if (($r['status'] ?? '') !== 'in_progress') {
                return false;
            }
            return (int) $r['total_subjects'] === 0 || (int) $r['mapped_subjects'] < (int) $r['total_subjects'];
        });

        // Group the pending requests by their target programme — the
        // stat shown per programme is "requests with a subject still to
        // map", not the raw total registered.
        $programmeStats = [];
        foreach ($pendingRequests as $r) {
            $programId = (int) $r['target_program_id'];
            if (!isset($programmeStats[$programId])) {
                $programmeStats[$programId] = [
                    'program_id' => $programId,
                    'program_name' => $r['target_program_name'],
                    'pending_count' => 0,
                ];
            }
            $programmeStats[$programId]['pending_count']++;
        }
        $programmeStats = array_values($programmeStats);
        usort($programmeStats, fn($a, $b) => strcmp($a['program_name'], $b['program_name']));

        require __DIR__ . '/../views/sme/overview.php';
    }

    /**
     * List of requests still awaiting mapping for ONE specific
     * programme (the drill-down from overview()). Access is enforced
     * server-side, same as requestDetail().
     */
    public function programmeRequests(): void
    {
        requireRole('sme');
        $userId = currentUser()['id'];
        $programId = (int) ($_GET['program_id'] ?? 0);

        if (!TransferRequest::smeHasAccessToProgram($userId, $programId)) {
            http_response_code(403);
            echo 'You are not responsible for any course in this programme.';
            return;
        }

        $program = Program::findById($programId);
        if ($program === null) {
            http_response_code(404);
            echo 'Programme not found.';
            return;
        }

        $allRequests = TransferRequest::getAllForSme($userId);
        $requests = array_filter($allRequests, function ($r) use ($programId) {
            return (int) $r['target_program_id'] === $programId
                && ($r['status'] ?? '') === 'in_progress'
                && ((int) $r['total_subjects'] === 0 || (int) $r['mapped_subjects'] < (int) $r['total_subjects']);
        });

        require __DIR__ . '/../views/sme/programme_requests.php';
    }

    /**
     * History: requests that are fully "done" (status = 'done', i.e.
     * validated by 2 different committee members on every subject) —
     * restricted to programmes where this SME has at least one course
     * (same source list as overview()/programmeRequests()).
     */
    /**
     * History: requests fully "done", PLUS requests marked "failed"
     * that THIS specific SME actively participated in confirming had
     * no match — not every failed request in a programme this SME has
     * access to, only the ones where they personally clicked "Confirm
     * No Match" (see SmeNoMatchConfirmation). getAllForSme() already
     * restricts the pool to requests in programmes where this SME has
     * at least one course, matching "was visible to this SME to map".
     */
    public function history(): void
    {
        requireRole('sme');
        $userId = currentUser()['id'];
        $allRequests = TransferRequest::getAllForSme($userId);

        $requests = array_filter($allRequests, function ($r) use ($userId) {
            $status = $r['status'] ?? '';
            if ($status === 'done') {
                return true;
            }
            if ($status === 'failed' && SmeNoMatchConfirmation::hasConfirmed((int) $r['id'], $userId)) {
                return true;
            }
            return false;
        });

        require __DIR__ . '/../views/sme/history.php';
    }

    /**
     * Detail screen for one student's request: shows all their subjects.
     * The SME can only propose/edit an equivalence using one of their
     * OWN assigned courses THAT BELONG TO THIS REQUEST'S TARGET
     * PROGRAMME; subjects already mapped to a course outside their
     * expertise are shown read-only.
     *
     * Access is enforced server-side, not just hidden from the list: an
     * SME with no course in this request's target programme is refused
     * even if they type the URL directly. Same for a request whose
     * syllabus/grade extraction hasn't been confirmed by a committee
     * member yet — getAllForSme() already excludes it from the list,
     * but that alone doesn't stop someone guessing the ?id= in the URL,
     * so it's re-checked here directly against the request itself.
     */
    public function requestDetail(): void
    {
        requireRole('sme');
        $userId = currentUser()['id'];
        $requestId = (int) ($_GET['id'] ?? 0);
        $message = null;

        $request = TransferRequest::findById($requestId);
        if ($request === null) {
            http_response_code(404);
            echo 'Request not found.';
            return;
        }

        if (empty($request['extraction_reviewed_at'])) {
            http_response_code(403);
            echo 'This request has not been released by the committee yet.';
            return;
        }

        if (!TransferRequest::smeHasAccessToProgram($userId, (int) $request['target_program_id'])) {
            http_response_code(403);
            echo 'You are not responsible for any course in this request\'s programme.';
            return;
        }

        $myCourses = SmeAssignment::getCoursesForUserAndProgram($userId, (int) $request['target_program_id']);
        $myCourseIds = array_map(fn($c) => (int) $c['id'], $myCourses);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['confirm_no_match'])) {
                $message = $this->handleNoMatchConfirmation($userId, $requestId, (int) $request['target_program_id']);
                if ($message['type'] === 'success') {
                    Notification::markAllReadForUserAndRequest($userId, $requestId);
                }
            } elseif (isset($_POST['confirm_mapping_done'])) {
                $message = $this->handleMappingDoneConfirmation($userId, $requestId, (int) $request['target_program_id']);
                if ($message['type'] === 'success') {
                    Notification::markAllReadForUserAndRequest($userId, $requestId);
                }
            } else {
                // handleMapping() clears notifications itself, scoped
                // per-course to the specific SMEs sharing the course(s)
                // actually acted upon — see its docblock.
                $message = $this->handleMapping($userId, $requestId, (int) $request['target_program_id'], $myCourseIds, $_POST);
            }
        }

        $subjects = TransferSubject::getByRequest($requestId);
        $hasMappedAnything = TransferSubject::hasSmeMappedOnRequest($requestId, $userId);
        $hasConfirmedNoMatch = SmeNoMatchConfirmation::hasConfirmed($requestId, $userId);
        $hasConfirmedMappingDone = SmeMappingDoneConfirmation::hasConfirmed($requestId, $userId);

        require __DIR__ . '/../views/sme/request_detail.php';
    }

    /**
     * Notifications-only page — the destination for the "Unread
     * Notifications" dashboard stat card, so it doesn't dump the person
     * back into the full programme-overview screen just to read/dismiss
     * their notifications.
     */
    public function notifications(): void
    {
        requireRole('sme');
        $userId = currentUser()['id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_notification_read'])) {
            Notification::markAsRead((int) $_POST['mark_notification_read'], $userId);
        }

        $notifications = Notification::getUnreadForUser($userId);

        require __DIR__ . '/../views/sme/notifications.php';
    }

    /**
     * Every subject this SME has proposed a mapping for (or, with
     * ?status=validated, only the ones fully validated by committee),
     * shown as a flat list directly — no more intermediate "pick a
     * programme" step.
     */
    public function myMappings(): void
    {
        requireRole('sme');
        $userId = currentUser()['id'];
        $onlyValidated = ($_GET['status'] ?? '') === 'validated';

        $subjects = TransferSubject::getMappedByUser($userId, $onlyValidated);

        require __DIR__ . '/../views/sme/my_mappings.php';
    }

    /**
     * Level 2: the actual list of subjects THIS SME mapped, scoped to
     * ONE programme (the drill-down from myMappings()).
     */
    public function myMappingsProgramme(): void
    {
        requireRole('sme');
        $userId = currentUser()['id'];
        $onlyValidated = ($_GET['status'] ?? '') === 'validated';
        $programId = (int) ($_GET['program_id'] ?? 0);

        $allSubjects = TransferSubject::getMappedByUser($userId, $onlyValidated);
        $subjects = array_values(array_filter($allSubjects, function ($s) use ($programId) {
            return (int) $s['target_program_id'] === $programId;
        }));

        $programName = null;
        foreach ($allSubjects as $s) {
            if ((int) $s['target_program_id'] === $programId) {
                $programName = $s['target_program_name'];
                break;
            }
        }
        if ($programName === null) {
            $program = Program::findById($programId);
            if ($program === null) {
                http_response_code(404);
                echo 'Programme not found.';
                return;
            }
            $programName = $program['name'];
        }

        require __DIR__ . '/../views/sme/my_mappings_programme.php';
    }

    /**
     * Records this SME's confirmation that none of their assigned
     * courses match any subject on this request. Once every SME with
     * at least one course assigned in the request's target programme
     * has confirmed the same thing, every committee member is notified
     * once (see SmeNoMatchConfirmation::allConfirmedForProgram() —
     * this naturally only fires the moment the LAST SME confirms,
     * since the UNIQUE(request_id, user_id) key prevents recounting
     * the same SME twice).
     */
    private function handleNoMatchConfirmation(int $userId, int $requestId, int $programId): array
    {
        if (TransferSubject::hasSmeMappedOnRequest($requestId, $userId)) {
            return ['type' => 'error', 'text' => 'You cannot confirm "no match" — you already have a proposed mapping on this request.'];
        }

        SmeNoMatchConfirmation::create($requestId, $userId);

        if (SmeNoMatchConfirmation::allConfirmedForProgram($requestId, $programId)) {
            Notification::notifyCommitteesForProgram(
                $requestId,
                $programId,
                'All SMEs assigned to this programme found no matching subject for this request — please review and confirm if no credit can be transferred.'
            );
        } else {
            // Not everyone has confirmed yet — nudge the OTHER SMEs of
            // this programme who haven't confirmed either, so they
            // check their own courses too instead of waiting passively.
            $actingName = currentUser()['name'] ?? 'An SME';
            $otherSmeIds = array_diff(SmeAssignment::getDistinctSmeUserIdsForProgram($programId), [$userId]);
            foreach ($otherSmeIds as $otherSmeId) {
                if (!SmeNoMatchConfirmation::hasConfirmed($requestId, (int) $otherSmeId)) {
                    Notification::create(
                        (int) $otherSmeId,
                        $requestId,
                        "{$actingName} confirmed none of their courses match any subject on this request — please check your own assigned courses and confirm the same if applicable."
                    );
                }
            }
        }

        return ['type' => 'success', 'text' => 'Confirmed — you found no match among your assigned courses for this request.'];
    }

    /**
     * Records this SME's confirmation that they've finished mapping
     * this request — whether or not they actually proposed anything.
     * Unlike handleNoMatchConfirmation(), this is NOT exclusive with
     * having mapped something: an SME who successfully mapped some
     * subjects still needs to signal "I'm done, nothing more from me"
     * so the request can eventually be finalized. Once every SME
     * assigned to the request's target programme has confirmed, every
     * committee member is notified once that some subjects may still
     * have no equivalent and are ready to be finalized — see
     * CommitteeController::handleFinalizeMapping().
     */
    private function handleMappingDoneConfirmation(int $userId, int $requestId, int $programId): array
    {
        SmeMappingDoneConfirmation::create($requestId, $userId);

        if (SmeMappingDoneConfirmation::allConfirmedForProgram($requestId, $programId)) {
            Notification::notifyCommitteesForProgram(
                $requestId,
                $programId,
                'All SMEs assigned to this programme have finished mapping this request — some subjects may still have no equivalent course. Please review and finalize.'
            );
        } else {
            // Not everyone has confirmed yet — nudge the OTHER SMEs of
            // this programme who haven't confirmed either.
            $actingName = currentUser()['name'] ?? 'An SME';
            $otherSmeIds = array_diff(SmeAssignment::getDistinctSmeUserIdsForProgram($programId), [$userId]);
            foreach ($otherSmeIds as $otherSmeId) {
                if (!SmeMappingDoneConfirmation::hasConfirmed($requestId, (int) $otherSmeId)) {
                    Notification::create(
                        (int) $otherSmeId,
                        $requestId,
                        "{$actingName} confirmed they're finished mapping this request — please finish yours and confirm too, if you haven't already."
                    );
                }
            }
        }

        return ['type' => 'success', 'text' => "Confirmed — you've finished mapping this request."];
    }

    /**
     * Handles the SME's mapping form. The form always submits every
     * subject row of the request (not just the one the SME actually
     * edited), so each row is diffed against its PREVIOUS stored values
     * before doing anything:
     *
     *  - "Validate" button clicked on a needs_sme_review row -> confirms
     *    the mapping as-is via confirmBySme(), notifies the committee
     *    member who requested review (or all committees if none
     *    specifically recorded) that the SME confirmed their suggestion.
     *  - Nothing changed at all (same course, same credit hours, no new
     *    remark) -> skipped entirely. This is what previously caused
     *    every already-reviewed/validated subject to be silently reset
     *    to "suggested" (and reappear in the committee's "Awaiting
     *    Validation" list) just because the SME edited a DIFFERENT row
     *    on the same form and hit save.
     *  - Only the remark changed (same course/credit hours) -> treated
     *    as a reply/note, not a new proposal: only the remark is saved,
     *    mapping_status and every signature field are left untouched
     *    (updateRemarkOnly() bumps needs_sme_review -> viewed_by_sme).
     *  - The course and/or credit hours actually changed -> a genuine
     *    new proposal, goes through suggestEquivalence() as before
     *    (resets to "suggested", clears prior signatures).
     *
     * When a subject was previously flagged "needs_sme_review" by a
     * specific committee member (see TransferSubject::requestSmeReview()),
     * the notification for a real/remark change goes ONLY to that
     * committee member — not every committee — since they're the one
     * waiting on a reply. For a brand-new proposal with no such pending
     * review request, every committee member is notified as before.
     * Every notification that relays an SME remark includes the actual
     * remark text, not just a generic "please review" — the committee
     * shouldn't have to open the request just to see what was written.
     */
    private function handleMapping(int $userId, int $requestId, int $programId, array $myCourseIds, array $post): array
    {
        $subjectIds = $post['subject_id'] ?? [];
        $equivalentCourseIds = $post['equivalent_course_id'] ?? [];
        $creditHoursTransferred = $post['credit_hours_transferred'] ?? [];
        $subjectRemarks = $post['subject_remarks'] ?? [];
        $validateSubjectId = (int) ($post['validate_subject'] ?? 0);
        $rejectSubjectId = (int) ($post['cannot_validate_subject'] ?? 0);        

        $updated = 0;
        $touchedCourseIds = [];
        foreach ($subjectIds as $i => $subjectId) {
            $subjectId = (int) $subjectId;
            $equivalentCourseId = (int) ($equivalentCourseIds[$i] ?? 0);
            $creditHours = (int) ($creditHoursTransferred[$i] ?? 0);
            $newRemark = trim($subjectRemarks[$i] ?? '');

            $existingSubject = TransferSubject::findById($subjectId);
            if ($existingSubject === null) {
                continue;
            }

            // Case 0: this row's "Validate" button was clicked. Only
            // meaningful for a row awaiting SME review — ignored
            // (falls through to normal handling) otherwise, so a
            // stray/duplicated validate_subject value can't confirm an
            // unrelated row.
            if ($validateSubjectId > 0 && $subjectId === $validateSubjectId
                && ($existingSubject['mapping_status'] ?? '') === 'needs_sme_review'
                && in_array((int) $existingSubject['equivalent_course_id'], $myCourseIds, true)) {
                TransferSubject::confirmBySme($subjectId, $newRemark !== '' ? $newRemark : null);
                $touchedCourseIds[] = (int) $existingSubject['equivalent_course_id'];
                $updated++;

                $notifyTargetId = !empty($existingSubject['review_requested_by'])
                    ? (int) $existingSubject['review_requested_by']
                    : null;
                $confirmMessage = "SME confirmed your suggestion for \"{$existingSubject['subject_name']}\".";
                if ($newRemark !== '') {
                    $confirmMessage .= " Remark: \"{$newRemark}\"";
                }

                if ($notifyTargetId !== null) {
                    Notification::create($notifyTargetId, $requestId, $confirmMessage);
                } else {                Notification::notifyCommitteesForProgram($requestId, $programId, $confirmMessage);
    
                }
                continue;
            }
                        // Case 0b: "Cannot Validate" button clicked. Only
            // meaningful for a row awaiting SME review. Does NOT touch
            // mapping_status or the disputed equivalent_course_id — the
            // subject might still have a different equivalent among
            // this SME's other courses, so nothing here is final. Just
            // relays the SME's rejection of THIS SPECIFIC proposed
            // course back to the committee member who asked for review.
            if ($rejectSubjectId > 0 && $subjectId === $rejectSubjectId
                && ($existingSubject['mapping_status'] ?? '') === 'needs_sme_review'
                && in_array((int) $existingSubject['equivalent_course_id'], $myCourseIds, true)) {
                TransferSubject::flagCannotValidate($subjectId, $newRemark !== '' ? $newRemark : null);
                $updated++;

                $notifyTargetId = !empty($existingSubject['review_requested_by'])
                    ? (int) $existingSubject['review_requested_by']
                    : null;
                $rejectMessage = "SME could not validate the proposed mapping for \"{$existingSubject['subject_name']}\" — this course does not appear to be the right equivalent. A different equivalent may still exist.";
                if ($newRemark !== '') {
                    $rejectMessage .= " Remark: \"{$newRemark}\"";
                }

                if ($notifyTargetId !== null) {
                    Notification::create($notifyTargetId, $requestId, $rejectMessage);
                } else {
                    Notification::notifyCommitteesForProgram($requestId, $programId, $rejectMessage);
                }
                continue;
            }

            // Skip rows the SME didn't touch (empty selection)
            if ($equivalentCourseId <= 0) {
                continue;
            }

            // Security check: only allow mapping to one of the SME's own courses
            if (!in_array($equivalentCourseId, $myCourseIds, true)) {
                continue;
            }

            if ($creditHours <= 0) {
                continue;
            }

            $previousRemark = $existingSubject['remarks'] ?? '';
            $previousCourseId = $existingSubject['equivalent_course_id'] !== null ? (int) $existingSubject['equivalent_course_id'] : null;
            $previousCreditHours = $existingSubject['credit_hours_transferred'] !== null ? (int) $existingSubject['credit_hours_transferred'] : null;

            $courseUnchanged = $equivalentCourseId === $previousCourseId;
            $creditsUnchanged = $creditHours === $previousCreditHours;
            $remarkChanged = $newRemark !== '' && $newRemark !== $previousRemark;

            $wasAwaitingSpecificReview = ($existingSubject['mapping_status'] ?? '') === 'needs_sme_review'
                && !empty($existingSubject['review_requested_by']);
            $reviewRequesterId = $wasAwaitingSpecificReview ? (int) $existingSubject['review_requested_by'] : null;

            // Nothing changed on this row at all -> skip, don't touch
            // the DB and don't notify anyone.
            if ($courseUnchanged && $creditsUnchanged && !$remarkChanged) {
                continue;
            }

            // Only the remark changed: a reply/note, not a new mapping
            // proposal. updateRemarkOnly() itself bumps
            // needs_sme_review -> viewed_by_sme when applicable.
            if ($courseUnchanged && $creditsUnchanged) {
                TransferSubject::updateRemarkOnly($subjectId, $newRemark);
                $updated++;
                $touchedCourseIds[] = $equivalentCourseId;

                if ($reviewRequesterId !== null) {
                    Notification::create(
                        $reviewRequesterId,
                        $requestId,
                        "SME viewed your request and responded: \"{$newRemark}\""
                    );
                }
                continue;
            }

            // The mapping itself changed (course and/or credit hours):
            // a genuine new proposal, restart the review chain.
            $remarksToSave = $newRemark !== '' ? $newRemark : ($existingSubject['remarks'] ?? null);
            TransferSubject::suggestEquivalence($subjectId, $equivalentCourseId, $creditHours, $userId, $remarksToSave);
            $updated++;
            $touchedCourseIds[] = $equivalentCourseId;

            if ($reviewRequesterId !== null) {
                $followUpMessage = "SME updated the mapping for \"{$existingSubject['subject_name']}\" following your review request — please take another look.";
                if ($newRemark !== '') {
                    $followUpMessage .= " Remark: \"{$newRemark}\"";
                }
                Notification::create($reviewRequesterId, $requestId, $followUpMessage);
            } else {
                // Brand-new proposal (or a fresh one with no pending
                // review request tied to a specific person): any
                // committee member can pick it up, so notify them all.
                // Include the SME's remark text (if any) so the
                // committee doesn't have to open the request just to
                // see what was written.
                $proposalMessage = "SME proposed a mapping for \"{$existingSubject['subject_name']}\" — please review.";
                if ($newRemark !== '') {
                    $proposalMessage .= " Remark: \"{$newRemark}\"";
                }
                Notification::notifyCommitteesForProgram($requestId, $programId, $proposalMessage);
            }
        }

        if ($updated === 0) {
            return ['type' => 'error', 'text' => 'No changes to save — nothing was modified.'];
        }

        // Clear notifications for every SME sharing one of the
        // course(s) actually acted upon in this submission — not every
        // SME in the programme. Several SMEs can be assigned to the
        // same course (handleNotifySmeButton() on the committee side
        // notifies all of them at once), so once any of them acts, the
        // alert is stale for the rest sharing that course.
        $smeIdsToNotifyClear = [];
        foreach (array_unique(array_filter($touchedCourseIds)) as $courseId) {
            $smeIdsToNotifyClear = array_merge($smeIdsToNotifyClear, SmeAssignment::getSmeUserIdsForCourse((int) $courseId));
        }
        $smeIdsToNotifyClear[] = $userId; // always include the acting SME
        Notification::markAllReadForRequestAndUsers($requestId, $smeIdsToNotifyClear);

        return ['type' => 'success', 'text' => $updated . ' subject(s) updated.'];
    }
}
