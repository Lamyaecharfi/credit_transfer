<?php
require_once __DIR__ . '/../config/database.php';

class TransferSubject
{
    /**
     * Bulk-inserts the subjects a student declares on the submission form.
     * $subjects is an array of ['subject_code','subject_name','grade','credit_hours']
     */
    public static function createMany(int $requestId, array $subjects): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO transfer_subjects (request_id, subject_code, subject_name, grade, credit_hours, syllabus_content)
             VALUES (:request_id, :subject_code, :subject_name, :grade, :credit_hours, :syllabus_content)'
        );

        foreach ($subjects as $subject) {
            $stmt->execute([
                'request_id' => $requestId,
                'subject_code' => $subject['subject_code'],
                'subject_name' => $subject['subject_name'],
                'grade' => $subject['grade'],
                'credit_hours' => $subject['credit_hours'],
                'syllabus_content' => $subject['syllabus_content'] ?? null,
            ]);
        }
    }
     /**
     * "Cannot Validate" button on the SME side, ONLY meaningful for a
     * row currently "needs_sme_review". Moves to "rejected_by_sme" — a
     * NON-terminal status distinct from both "needs_sme_review" (so the
     * row visibly changes and no longer looks untouched) and
     * "no_equivalent_found" (so the committee/SME both know a
     * different equivalent might still exist). Deliberately leaves
     * equivalent_course_id and credit_hours_transferred as-is (not
     * cleared) — they stay visible for reference/history, and the row
     * remains editable so the SME can simply pick a different course
     * and re-save, which goes through the normal "genuine new
     * proposal" path via suggestEquivalence().
     */
    public static function flagCannotValidate(int $subjectId, ?string $remarks): void
    {
        $pdo = Database::getConnection();
        $existing = self::findById($subjectId);
        if ($existing === null) {
            return;
        }

        $remarksToSave = ($remarks !== null && $remarks !== '') ? $remarks : ($existing['remarks'] ?? null);

        $stmt = $pdo->prepare(
            'UPDATE transfer_subjects SET mapping_status = "rejected_by_sme", remarks = :remarks WHERE id = :id'
        );
        $stmt->execute(['remarks' => $remarksToSave, 'id' => $subjectId]);
    }
        /**
     * Hard-deletes a subject entirely — used by the committee's
     * Extraction Review screen when the algorithm extracted something
     * that was never a real transferable subject (mis-extraction, or a
     * genuine module the institution simply doesn't offer for
     * transfer). No table has a foreign key on transfer_subjects.id,
     * so this is always safe; the caller is responsible for only
     * allowing it while mapping_status is still "pending" — see
     * CommitteeController::handleExtractionUpdate().
     */
    public static function delete(int $subjectId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM transfer_subjects WHERE id = :id');
        $stmt->execute(['id' => $subjectId]);
    }

    /**
     * Returns all subject rows for a request, joined with the equivalent
     * UNITEN course (if matched) and the names of the SME who proposed
     * the mapping plus the first/second committee members who reviewed it.
     */
    public static function getByRequest(int $requestId): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT ts.*,
                       c.course_code AS equivalent_course_code,
                       c.name AS equivalent_course_name,
                       c.credits AS equivalent_credit_hours,
                       mapper.first_name AS mapped_by_first_name,
                       mapper.last_name AS mapped_by_last_name,
                       mapper.role AS mapped_by_role,
                       fc.first_name AS first_committee_first_name,
                       fc.last_name AS first_committee_last_name,
                       sc.first_name AS second_committee_first_name,
                       sc.last_name AS second_committee_last_name,
                       rr.first_name AS review_requested_by_first_name,
                       rr.last_name AS review_requested_by_last_name
                FROM transfer_subjects ts
                LEFT JOIN courses c ON ts.equivalent_course_id = c.id
                LEFT JOIN users mapper ON ts.mapped_by = mapper.id
                LEFT JOIN users fc ON ts.first_committee_id = fc.id
                LEFT JOIN users sc ON ts.second_committee_id = sc.id
                LEFT JOIN users rr ON ts.review_requested_by = rr.id
                WHERE ts.request_id = :request_id
                ORDER BY ts.id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['request_id' => $requestId]);
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM transfer_subjects WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Used ONLY by the new pre-committee "Extraction Review" screen
     * (CommitteeController::extractionReview()), BEFORE any equivalence
     * mapping happens. Overwrites the raw fields the algorithm extracted
     * from the syllabus/transcript (code, name, grade, credit hours,
     * raw syllabus text used later for the comparison modal on the
     * mapping screen) with whatever the committee member corrected them
     * to. Deliberately does NOT touch equivalent_course_id,
     * credit_hours_transferred, mapping_status or any signature field —
     * those only exist once mapping starts, which happens after this
     * step.
     */
    public static function updateExtractedFields(int $subjectId, string $subjectCode, string $subjectName, ?string $grade, ?int $creditHours, ?string $syllabusContent): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE transfer_subjects
             SET subject_code = :subject_code,
                 subject_name = :subject_name,
                 grade = :grade,
                 credit_hours = :credit_hours,
                 syllabus_content = :syllabus_content
             WHERE id = :id'
        );
        $stmt->execute([
            'subject_code' => $subjectCode,
            'subject_name' => $subjectName,
            'grade' => $grade,
            'credit_hours' => $creditHours,
            'syllabus_content' => $syllabusContent,
            'id' => $subjectId,
        ]);
    }

    /**
     * Committee action on one subject row (save button on the request
     * detail screen). This single method implements the "2 different
     * committee members" rule:
     *
     *  - No equivalent course given -> subject is cleared back to "pending"
     *    (also wipes any previous first/second committee signatures).
     *  - A DIFFERENT course than before is given -> treated as a brand new
     *    proposal by THIS committee member: becomes "first_confirmed" and
     *    resets any previous signatures (the old chain no longer applies
     *    to a changed mapping).
     *  - The SAME course as before is (re)submitted:
     *      - no first committee recorded yet -> this committee becomes
     *        the first signer ("first_confirmed")
     *      - a first committee is already recorded and it's a DIFFERENT
     *        person -> this committee becomes the second signer, the
     *        subject becomes "validated"
     *      - the first committee is the SAME person submitting again ->
     *        rejected (a single person cannot provide both signatures),
     *        only remarks/credit hours are updated
     *      - already "validated" -> left untouched (idempotent), only
     *        remarks/credit hours are updated
     *
     * NOTE: this method is never called for a row where the committee
     * only clicked "Notify SME" without changing the mapping — that
     * case is handled separately by requestSmeReview(), which does NOT
     * count as a committee signature. See CommitteeController::handleUpdate().
     *
     * Returns one of: 'cleared', 'first_confirmed', 'validated',
     * 'same_committee_cannot_confirm_twice', 'already_validated'.
     */
    public static function updateEquivalence(int $subjectId, ?int $equivalentCourseId, ?int $creditHoursTransferred, ?string $remarks, int $committeeUserId): string
    {
        $pdo = Database::getConnection();
        $existing = self::findById($subjectId);
        if ($existing === null) {
            return 'not_found';
        }

        $previousCourseId = $existing['equivalent_course_id'] !== null ? (int) $existing['equivalent_course_id'] : null;

        // 1. No course selected: clear everything back to "pending".
        if ($equivalentCourseId === null) {
            $stmt = $pdo->prepare(
                'UPDATE transfer_subjects
                 SET equivalent_course_id = NULL,
                     credit_hours_transferred = NULL,
                     remarks = :remarks,
                     mapping_status = "pending",
                     first_committee_id = NULL,
                     first_committee_at = NULL,
                     second_committee_id = NULL,
                     second_committee_at = NULL,
                     confirmed_by = NULL,
                     confirmed_at = NULL,
                     review_requested_by = NULL
                 WHERE id = :id'
            );
            $stmt->execute(['remarks' => $remarks, 'id' => $subjectId]);
            return 'cleared';
        }

        // 2. A DIFFERENT course than before: brand new proposal by this
        //    committee member, restarts the 2-signature chain.
        if ($previousCourseId !== $equivalentCourseId) {
            $stmt = $pdo->prepare(
                'UPDATE transfer_subjects
                 SET equivalent_course_id = :equivalent_course_id,
                     credit_hours_transferred = :credit_hours_transferred,
                     remarks = :remarks,
                     mapping_status = "first_confirmed",
                     mapped_by = :committee_user_id,
                     mapped_at = NOW(),
                     first_committee_id = :committee_user_id2,
                     first_committee_at = NOW(),
                     second_committee_id = NULL,
                     second_committee_at = NULL,
                     confirmed_by = NULL,
                     confirmed_at = NULL,
                     review_requested_by = NULL
                 WHERE id = :id'
            );
            $stmt->execute([
                'equivalent_course_id' => $equivalentCourseId,
                'credit_hours_transferred' => $creditHoursTransferred,
                'remarks' => $remarks,
                'committee_user_id' => $committeeUserId,
                'committee_user_id2' => $committeeUserId,
                'id' => $subjectId,
            ]);
            return 'first_confirmed';
        }

        // 3. Same course as before -> this is a confirmation click.
        if ($existing['mapping_status'] === 'validated') {
            $stmt = $pdo->prepare(
                'UPDATE transfer_subjects
                 SET credit_hours_transferred = :credit_hours_transferred, remarks = :remarks
                 WHERE id = :id'
            );
            $stmt->execute([
                'credit_hours_transferred' => $creditHoursTransferred,
                'remarks' => $remarks,
                'id' => $subjectId,
            ]);
            return 'already_validated';
        }

        $existingFirstCommitteeId = $existing['first_committee_id'] !== null ? (int) $existing['first_committee_id'] : null;

        if ($existingFirstCommitteeId === null) {
            // Nobody signed yet (e.g. fresh SME suggestion): this committee becomes the first signer.
            // mapped_by is backfilled via COALESCE as a defensive fallback
            // (should already be set by this point in practice).
            $stmt = $pdo->prepare(
                'UPDATE transfer_subjects
                 SET credit_hours_transferred = :credit_hours_transferred,
                     remarks = :remarks,
                     mapping_status = "first_confirmed",
                     first_committee_id = :committee_user_id,
                     first_committee_at = NOW(),
                     review_requested_by = NULL,
                     mapped_by = COALESCE(mapped_by, :committee_user_id2),
                     mapped_at = COALESCE(mapped_at, NOW())
                 WHERE id = :id'
            );
            $stmt->execute([
                'credit_hours_transferred' => $creditHoursTransferred,
                'remarks' => $remarks,
                'committee_user_id' => $committeeUserId,
                'committee_user_id2' => $committeeUserId,
                'id' => $subjectId,
            ]);
            return 'first_confirmed';
        }

        if ($existingFirstCommitteeId === $committeeUserId) {
            // Same person trying to confirm their own first signature: rejected.
            $stmt = $pdo->prepare(
                'UPDATE transfer_subjects
                 SET credit_hours_transferred = :credit_hours_transferred, remarks = :remarks
                 WHERE id = :id'
            );
            $stmt->execute([
                'credit_hours_transferred' => $creditHoursTransferred,
                'remarks' => $remarks,
                'id' => $subjectId,
            ]);
            return 'same_committee_cannot_confirm_twice';
        }

        // A DIFFERENT committee member is confirming: this is the final, second signature.
        $stmt = $pdo->prepare(
            'UPDATE transfer_subjects
             SET credit_hours_transferred = :credit_hours_transferred,
                 remarks = :remarks,
                 mapping_status = "validated",
                 second_committee_id = :committee_user_id,
                 second_committee_at = NOW(),
                 confirmed_by = :committee_user_id2,
                 confirmed_at = NOW(),
                 review_requested_by = NULL
             WHERE id = :id'
        );
        $stmt->execute([
            'credit_hours_transferred' => $creditHoursTransferred,
            'remarks' => $remarks,
            'committee_user_id' => $committeeUserId,
            'committee_user_id2' => $committeeUserId,
            'id' => $subjectId,
        ]);
        return 'validated';
    }
        /**
     * Closes out every subject of a request as "no_equivalent_found"
     * when the whole request is confirmed "failed" (see
     * CommitteeController::handleMarkFailed()'s second/confirming
     * click). Deliberately skips subjects already "validated" — by the
     * time a request reaches this point, every SME assigned to the
     * programme should have confirmed no match exists, so a genuinely
     * validated subject shouldn't be possible here, but this guard
     * keeps real signed-off work from ever being silently overwritten
     * in an edge case. Returns how many rows were updated.
     */
    public static function markAllAsFailed(int $requestId): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE transfer_subjects SET mapping_status = "no_equivalent_found" WHERE request_id = :request_id AND mapping_status != "validated"'
        );
        $stmt->execute(['request_id' => $requestId]);
        return $stmt->rowCount();
    }

    /**
     * "Notify SME" action: the committee is NOT ready to sign off on
     * this mapping, just flagging it back to the SME for a second look
     * (e.g. via a remark) — but the course/credit-hours the committee
     * just selected ARE saved (previously this method only touched
     * remarks/status, silently discarding whatever mapping the
     * committee had just chosen on that row). This does NOT count as a
     * committee signature — mapping_status moves to "needs_sme_review"
     * instead of "first_confirmed"/"validated", and first/second
     * committee signature fields are left untouched (whatever
     * signatures already existed, if any, are preserved so nothing is
     * silently lost — but the subject won't show up in "Awaiting
     * Validation" while it's waiting on the SME). review_requested_by
     * records who asked, so the SME's reply notifies that specific
     * person instead of every committee member.
     */
    public static function requestSmeReview(int $subjectId, ?int $equivalentCourseId, ?int $creditHoursTransferred, ?string $remarks, int $committeeUserId): void
    {
        $pdo = Database::getConnection();

        if ($equivalentCourseId !== null) {
            $stmt = $pdo->prepare(
                'UPDATE transfer_subjects
                 SET equivalent_course_id = :equivalent_course_id,
                     credit_hours_transferred = :credit_hours_transferred,
                     remarks = :remarks,
                     mapping_status = "needs_sme_review",
                     review_requested_by = :committee_user_id,
                     mapped_by = COALESCE(mapped_by, :committee_user_id2),
                     mapped_at = COALESCE(mapped_at, NOW())
                 WHERE id = :id'
            );
            $stmt->execute([
                'equivalent_course_id' => $equivalentCourseId,
                'credit_hours_transferred' => $creditHoursTransferred,
                'remarks' => $remarks,
                'committee_user_id' => $committeeUserId,
                'committee_user_id2' => $committeeUserId,
                'id' => $subjectId,
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE transfer_subjects
             SET equivalent_course_id = NULL,
                 credit_hours_transferred = :credit_hours_transferred,
                 remarks = :remarks,
                 mapping_status = "needs_sme_review",
                 review_requested_by = :committee_user_id
             WHERE id = :id'
        );
        $stmt->execute([
            'credit_hours_transferred' => $creditHoursTransferred,
            'remarks' => $remarks,
            'committee_user_id' => $committeeUserId,
            'id' => $subjectId,
        ]);
    }

    /**
     * Saves a row's mapping fields (equivalent course, credit hours,
     * remark) WITHOUT touching mapping_status or any committee
     * signature field. Used for the shared "Save & Review" submit on
     * the committee screen: simply saving the form (without clicking a
     * specific row's "Validate" button) must never count as a
     * committee signature — only an explicit Validate click does, via
     * updateEquivalence().
     */
    /**
     * Saves a row's mapping fields (equivalent course, credit hours,
     * remark) WITHOUT touching mapping_status or any committee
     * signature field. Used for the shared "Save & Review" submit on
     * the committee screen: simply saving the form (without clicking a
     * specific row's "Validate" button) must never count as a
     * committee signature — only an explicit Validate click does, via
     * updateEquivalence(). mapped_by/mapped_at ARE backfilled here
     * (only when currently NULL, never overwritten) whenever a course
     * is actually present — otherwise a subject whose course was
     * entered through a plain save (never an explicit SME proposal or
     * "Validate" click) would show a permanently blank "Proposed by"
     * column even once later validated, since none of the signature
     * paths in updateEquivalence() set mapped_by either once a course
     * is already on the row.
     */
    public static function updateMappingFieldsOnly(int $subjectId, ?int $equivalentCourseId, ?int $creditHoursTransferred, ?string $remarks, int $committeeUserId): void
    {
        $pdo = Database::getConnection();

        if ($equivalentCourseId !== null) {
            $stmt = $pdo->prepare(
                'UPDATE transfer_subjects
                 SET equivalent_course_id = :equivalent_course_id,
                     credit_hours_transferred = :credit_hours_transferred,
                     remarks = :remarks,
                     mapped_by = COALESCE(mapped_by, :committee_user_id),
                     mapped_at = COALESCE(mapped_at, NOW())
                 WHERE id = :id'
            );
            $stmt->execute([
                'equivalent_course_id' => $equivalentCourseId,
                'credit_hours_transferred' => $creditHoursTransferred,
                'remarks' => $remarks,
                'committee_user_id' => $committeeUserId,
                'id' => $subjectId,
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE transfer_subjects
             SET equivalent_course_id = NULL,
                 credit_hours_transferred = :credit_hours_transferred,
                 remarks = :remarks
             WHERE id = :id'
        );
        $stmt->execute([
            'credit_hours_transferred' => $creditHoursTransferred,
            'remarks' => $remarks,
            'id' => $subjectId,
        ]);
    }

    /**
     * Updates ONLY the remark text, leaving equivalent course, credit
     * hours, and every signature field untouched. If the row was
     * "needs_sme_review", this counts as the SME's reply WITHOUT
     * validating the mapping — status moves to "viewed_by_sme" so the
     * committee knows the SME has seen and responded, but hasn't
     * confirmed. Any other status is left as-is.
     */
    public static function updateRemarkOnly(int $subjectId, string $remark): void
    {
        $pdo = Database::getConnection();
        $existing = self::findById($subjectId);
        if ($existing === null) {
            return;
        }

        $newStatus = $existing['mapping_status'] === 'needs_sme_review'
            ? 'viewed_by_sme'
            : $existing['mapping_status'];

        $stmt = $pdo->prepare(
            'UPDATE transfer_subjects SET remarks = :remarks, mapping_status = :status WHERE id = :id'
        );
        $stmt->execute(['remarks' => $remark, 'status' => $newStatus, 'id' => $subjectId]);
    }

    /**
     * "Validate" button on the SME side, ONLY meaningful for a row
     * currently "needs_sme_review". Confirms the mapping the committee
     * flagged AS-IS (does NOT touch equivalent_course_id or
     * credit_hours_transferred — changing those is a separate action,
     * a new proposal via suggestEquivalence()). Optionally saves a
     * closing remark alongside the confirmation; if none given, the
     * existing remark is preserved.
     */
    public static function confirmBySme(int $subjectId, ?string $remarks): void
    {
        $pdo = Database::getConnection();
        $existing = self::findById($subjectId);
        if ($existing === null) {
            return;
        }

        $remarksToSave = ($remarks !== null && $remarks !== '') ? $remarks : ($existing['remarks'] ?? null);

        $stmt = $pdo->prepare(
            'UPDATE transfer_subjects
             SET mapping_status = "confirmed_by_sme",
                 remarks = :remarks
             WHERE id = :id'
        );
        $stmt->execute(['remarks' => $remarksToSave, 'id' => $subjectId]);
    }

    /**
     * Sum of approved credit hours for a request (used as "Total Credit Transferred").
     */
    /**
     * Restricted to "validated" (2 different committee signatures)
     * only — credit_hours_transferred gets a value as soon as an
     * SME/committee proposes a mapping, well before the 2-signature
     * requirement is met, so summing unconditionally would overstate
     * what's actually confirmed as transferred.
     */
    public static function getTotalTransferred(int $requestId): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT COALESCE(SUM(credit_hours_transferred), 0) AS total
             FROM transfer_subjects WHERE request_id = :request_id AND mapping_status = "validated"'
        );
        $stmt->execute(['request_id' => $requestId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * True if this SME has an authored mapping (mapped_by = userId) on
     * at least one subject of this request. Used to disable the "no
     * match" confirmation checkbox on the SME's request-detail screen —
     * confirming "nothing matches" makes no sense once they've already
     * proposed a mapping on this same request.
     */
    public static function hasSmeMappedOnRequest(int $requestId, int $userId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM transfer_subjects WHERE request_id = :request_id AND mapped_by = :user_id'
        );
        $stmt->execute(['request_id' => $requestId, 'user_id' => $userId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * How many subjects of this request are still untouched ("pending"
     * — no SME ever proposed anything for them). Used by the committee
     * screen to decide whether the "Finalize" action has anything to
     * do, and to show a count in its confirmation prompt.
     */
    public static function countPendingForRequest(int $requestId): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM transfer_subjects WHERE request_id = :request_id AND mapping_status = "pending"'
        );
        $stmt->execute(['request_id' => $requestId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Committee "Finalize" action: every subject of this request still
     * sitting at "pending" (nobody — no SME — ever proposed a mapping
     * for it) is closed out as "no_equivalent_found", a terminal state
     * distinct from "pending" so the overall request can reach "done"
     * without waiting forever on subjects nobody could match. Subjects
     * mid-flight (suggested, first_confirmed, needs_sme_review,
     * viewed_by_sme, confirmed_by_sme) are deliberately left untouched
     * — this only sweeps up genuinely untouched rows, never discards
     * work in progress. Returns how many rows were updated.
     */
    public static function finalizeUnmappedSubjects(int $requestId): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE transfer_subjects SET mapping_status = "no_equivalent_found" WHERE request_id = :request_id AND mapping_status = "pending"'
        );
        $stmt->execute(['request_id' => $requestId]);
        return $stmt->rowCount();
    }

    /**
     * All subject rows across all requests that still need an equivalent
     * course proposed (status 'pending') — used by the SME dashboard,
     * and by the admin "Pending Sitewide" stat card/page.
     */
    public static function getPendingForSme(): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT ts.*, tr.id AS request_id, tr.target_program_id, p.name AS target_program_name,
                        u.first_name, u.last_name, s.student_number
                FROM transfer_subjects ts
                JOIN transfer_requests tr ON ts.request_id = tr.id
                JOIN students s ON tr.student_id = s.id
                JOIN users u ON s.user_id = u.id
                JOIN programs p ON tr.target_program_id = p.id
                WHERE ts.mapping_status = "pending"
                ORDER BY tr.submitted_at';
        return $pdo->query($sql)->fetchAll();
    }

    /**
     * SME proposes an equivalence: sets the course + credit hours and
     * marks the row as "suggested", awaiting committee review. Resets
     * any previous committee signatures, since a changed/new suggestion
     * needs a fresh review from scratch. Also clears review_requested_by
     * — once the SME has responded (whether or not this call changes
     * the actual course/credit hours), the pending review request is
     * considered addressed. Accepts an optional remark (reply to the
     * committee, or a note explaining the mapping choice). If left
     * blank, keeps the previous remark untouched instead of erasing it.
     */
    public static function suggestEquivalence(int $subjectId, int $equivalentCourseId, int $creditHoursTransferred, int $smeUserId, ?string $remarks = null): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE transfer_subjects
             SET equivalent_course_id = :equivalent_course_id,
                 credit_hours_transferred = :credit_hours_transferred,
                 remarks = :remarks,
                 mapping_status = "suggested",
                 mapped_by = :mapped_by,
                 mapped_at = NOW(),
                 first_committee_id = NULL,
                 first_committee_at = NULL,
                 second_committee_id = NULL,
                 second_committee_at = NULL,
                 confirmed_by = NULL,
                 confirmed_at = NULL,
                 review_requested_by = NULL
             WHERE id = :id'
        );
        $stmt->execute([
            'equivalent_course_id' => $equivalentCourseId,
            'credit_hours_transferred' => $creditHoursTransferred,
            'remarks' => $remarks,
            'mapped_by' => $smeUserId,
            'id' => $subjectId,
        ]);
    }

    /**
     * @deprecated Superseded by updateEquivalence()'s 2-signature logic.
     * Kept only so older code calling this directly doesn't fatal-error.
     */
    public static function confirmMapping(int $subjectId, int $committeeUserId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE transfer_subjects
             SET mapping_status = "validated", confirmed_by = :confirmed_by, confirmed_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute(['confirmed_by' => $committeeUserId, 'id' => $subjectId]);
    }

    /**
     * All subject rows a given committee member has proposed a mapping
     * for (mapped_by = user), joined with the student and equivalent
     * course for display.
     * Used by the "My Proposed Mappings" / "Validated by Committee"
     * dashboard stat cards, which link here with an optional filter.
     */
    public static function getMappedByUser(int $userId, bool $onlyValidated = false): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT ts.*, tr.id AS request_id, tr.target_program_id,
                       u.first_name, u.last_name, s.student_number,
                       p.name AS target_program_name,
                       c.course_code AS equivalent_course_code, c.name AS equivalent_course_name
                FROM transfer_subjects ts
                JOIN transfer_requests tr ON ts.request_id = tr.id
                JOIN students s ON tr.student_id = s.id
                JOIN users u ON s.user_id = u.id
                JOIN programs p ON tr.target_program_id = p.id
                LEFT JOIN courses c ON ts.equivalent_course_id = c.id
                WHERE ts.mapped_by = :user_id';
        if ($onlyValidated) {
            $sql .= ' AND ts.mapping_status = "validated"';
        }
        $sql .= ' ORDER BY p.name, tr.submitted_at DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Powers the 5 clickable committee dashboard stat cards. $type is one of:
     *  - 'awaiting_validation': everything sitewide THIS committee member
     *    could act on — subjects freshly proposed by an SME
     *    (mapping_status = 'suggested', no committee signature yet) PLUS
     *    subjects with a 1st signature from a DIFFERENT committee member
     *    (mapping_status = 'first_confirmed' AND first_committee_id !=
     *    this user) awaiting a 2nd, different signature. Excludes
     *    subjects this same user already first-signed themselves, and
     *    excludes 'needs_sme_review' subjects — those are waiting on the
     *    SME, not on a committee signature.
     *  - 'proposed_by_others': subset restricted to 'first_confirmed'
     *    only, where someone ELSE already gave the 1st signature — a
     *    committee member can't be both signers of their own proposal.
     *  - 'my_proposed': subjects this committee member both AUTHORED
     *    (mapped_by) and first-signed themselves — a self-initiated
     *    mapping, not one relayed from an SME suggestion.
     *  - 'my_verified': subjects this committee member first-signed but
     *    did NOT author — i.e. an SME (or another committee member)
     *    proposed it and this person gave it its first committee
     *    signature. This is a review/verification, not authorship.
     *  - 'validated': sitewide, fully validated (2 different committee
     *    signatures) — not filtered to "mine", since the whole point is
     *    it went through two different people.
     */
    public static function getForCommitteeStat(int $userId, string $type, ?array $allowedProgramIds = null): array
    {
        $pdo = Database::getConnection();
        $base = 'SELECT ts.*, tr.id AS request_id, tr.target_program_id,
                        stu.first_name, stu.last_name, s.student_number,
                        p.name AS target_program_name,
                        c.course_code AS equivalent_course_code, c.name AS equivalent_course_name,
                        mapper.first_name AS mapped_by_first_name, mapper.last_name AS mapped_by_last_name,
                        mapper.role AS mapped_by_role,
                        fc.first_name AS first_committee_first_name, fc.last_name AS first_committee_last_name,
                        sc.first_name AS second_committee_first_name, sc.last_name AS second_committee_last_name
                 FROM transfer_subjects ts
                 JOIN transfer_requests tr ON ts.request_id = tr.id
                 JOIN students s ON tr.student_id = s.id
                 JOIN users stu ON s.user_id = stu.id
                 JOIN programs p ON tr.target_program_id = p.id
                 LEFT JOIN courses c ON ts.equivalent_course_id = c.id
                 LEFT JOIN users mapper ON ts.mapped_by = mapper.id
                 LEFT JOIN users fc ON ts.first_committee_id = fc.id
                 LEFT JOIN users sc ON ts.second_committee_id = sc.id';

        switch ($type) {
            case 'awaiting_validation':
                $where = '(ts.mapping_status = "suggested" OR (ts.mapping_status = "first_confirmed" AND ts.first_committee_id != :user_id))';
                $params = ['user_id' => $userId];
                break;
            case 'proposed_by_others':
                $where = 'ts.mapping_status = "first_confirmed" AND ts.first_committee_id IS NOT NULL AND ts.first_committee_id != :user_id';
                $params = ['user_id' => $userId];
                break;
            case 'my_proposed':
                $where = 'ts.first_committee_id = :user_id AND ts.mapped_by = :user_id2';
                $params = ['user_id' => $userId, 'user_id2' => $userId];
                break;
            case 'my_verified':
                $where = 'ts.first_committee_id = :user_id AND ts.mapped_by IS NOT NULL AND ts.mapped_by != :user_id2';
                $params = ['user_id' => $userId, 'user_id2' => $userId];
                break;
            case 'validated':
                $where = 'ts.mapping_status = "validated"';
                $params = [];
                break;
            default:
                return [];
        }

        // Restrict to the committee member's accessible programmes (see
        // CommitteeAssignment::getAccessibleProgramIds()). $allowedProgramIds
        // === null means no restriction (not wired up / admin use).
        // An empty array means the committee has access to NO programme
        // at all — short-circuit to an empty result rather than running
        // an invalid empty "IN ()" clause.
        if ($allowedProgramIds !== null) {
            if (empty($allowedProgramIds)) {
                return [];
            }
            $placeholders = [];
            foreach (array_values($allowedProgramIds) as $i => $programId) {
                $key = 'prog' . $i;
                $placeholders[] = ':' . $key;
                $params[$key] = (int) $programId;
            }
            $where .= ' AND tr.target_program_id IN (' . implode(',', $placeholders) . ')';
        }

        $sql = $base . ' WHERE ' . $where . ' ORDER BY p.name, tr.submitted_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
