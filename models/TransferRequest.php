<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/TransferSubject.php';
require_once __DIR__ . '/Document.php';

class TransferRequest
{
    /**
     * Creates a new transfer request together with its subject list and
     * the uploaded documents (syllabus + transcript).
     * extraction_reviewed_at is left NULL on purpose: the request stays
     * invisible to Overview/SME until a committee member confirms the
     * extraction via markExtractionReviewed().
     */
    public static function create(array $data, array $subjects, string $syllabusPath, string $transcriptPath): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO transfer_requests
                (student_id, academic_year, semester, source_institution_name, source_programme_name,
                 level_of_studies, year_completed, target_program_id, transfer_type,
                 status, subject_registration_status)
             VALUES
                (:student_id, :academic_year, :semester, :source_institution_name, :source_programme_name,
                 :level_of_studies, :year_completed, :target_program_id, :transfer_type,
                 \'in_progress\', \'pending\')'
        );
        $stmt->execute([
            'student_id' => $data['student_id'],
            'academic_year' => $data['academic_year'],
            'semester' => $data['semester'] ?? null,
            'source_institution_name' => $data['source_institution_name'],
            'source_programme_name' => $data['source_programme_name'],
            'level_of_studies' => $data['level_of_studies'],
            'year_completed' => $data['year_completed'],
            'target_program_id' => $data['target_program_id'],
            'transfer_type' => $data['transfer_type'],
        ]);

        $requestId = (int) $pdo->lastInsertId();

        TransferSubject::createMany($requestId, $subjects);
        Document::create($requestId, 'syllabus', $syllabusPath);
        Document::create($requestId, 'transcript', $transcriptPath);

        return $requestId;
    }
        /**
     * First step of the 2-committee "failed" verdict: records WHO
     * proposed it, without changing status yet. markFailed() (the
     * second, confirming step) is what actually finalizes it — mirrors
     * the first_committee_id/second_committee_id pattern already used
     * for individual subjects, just at the whole-request level.
     */
    public static function proposeFailed(int $requestId, int $committeeUserId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE transfer_requests SET failed_proposed_by = :user_id, failed_proposed_at = NOW() WHERE id = :id'
        );
        $stmt->execute(['user_id' => $committeeUserId, 'id' => $requestId]);
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT tr.*,
                       s.student_number, s.nationality, s.ic_number, s.user_id AS student_user_id,
                       u.first_name, u.last_name,
                       CONCAT(
                           TRIM(REPLACE(REPLACE(p.name, \' Honours\', \'\'), \'Honours \', \'\')),
                           \' — \',
                           CASE WHEN p.variant = \'international\' THEN \'International\' ELSE \'Local\' END
                       ) AS target_program_name,
                       sb.first_name AS suggested_by_first_name, sb.last_name AS suggested_by_last_name,
                       vb.first_name AS validated_by_first_name, vb.last_name AS validated_by_last_name,
                       erb.first_name AS extraction_reviewed_by_first_name, erb.last_name AS extraction_reviewed_by_last_name,
                       fpb.first_name AS failed_proposed_by_first_name, fpb.last_name AS failed_proposed_by_last_name
                FROM transfer_requests tr
                JOIN students s ON tr.student_id = s.id
                JOIN users u ON s.user_id = u.id
                JOIN programs p ON tr.target_program_id = p.id
                LEFT JOIN users sb ON tr.suggested_by = sb.id
                LEFT JOIN users vb ON tr.validated_by = vb.id
                LEFT JOIN users erb ON tr.extraction_reviewed_by = erb.id
                LEFT JOIN users fpb ON tr.failed_proposed_by = fpb.id
                WHERE tr.id = :id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * total_credits_transferred is deliberately restricted to
     * "validated" subjects only — credit_hours_transferred gets a
     * value as soon as an SME/committee proposes a mapping (well
     * before the 2-committee-signature requirement is met), so
     * summing it unconditionally would show the student credits as
     * "transferred" before that's actually true.
     */
    public static function getByStudent(int $studentId): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT tr.*,
                       CONCAT(
                           TRIM(REPLACE(REPLACE(p.name, \' Honours\', \'\'), \'Honours \', \'\')),
                           \' — \',
                           CASE WHEN p.variant = \'international\' THEN \'International\' ELSE \'Local\' END
                       ) AS target_program_name,
                       COUNT(ts.id) AS total_subjects,
                       SUM(ts.mapping_status NOT IN ("pending", "no_equivalent_found")) AS mapped_subjects,
                       SUM(ts.mapping_status = "validated") AS validated_subjects,
                       SUM(ts.mapping_status = "no_equivalent_found") AS no_equivalent_subjects,
                       COALESCE(SUM(CASE WHEN ts.mapping_status = "validated" THEN ts.credit_hours_transferred ELSE 0 END), 0) AS total_credits_transferred,
                       COALESCE(SUM(ts.credit_hours), 0) AS total_credits_claimed
                FROM transfer_requests tr
                JOIN programs p ON tr.target_program_id = p.id
                LEFT JOIN transfer_subjects ts ON ts.request_id = tr.id
                WHERE tr.student_id = :student_id
                GROUP BY tr.id
                ORDER BY tr.submitted_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['student_id' => $studentId]);
        return $stmt->fetchAll();
    }

    public static function getPendingExtractionReview(?array $allowedProgramIds = null): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT tr.*, u.first_name, u.last_name, s.student_number,
                       CONCAT(
                           TRIM(REPLACE(REPLACE(p.name, \' Honours\', \'\'), \'Honours \', \'\')),
                           \' — \',
                           CASE WHEN p.variant = \'international\' THEN \'International\' ELSE \'Local\' END
                       ) AS target_program_name,
                       COUNT(ts.id) AS total_subjects
                FROM transfer_requests tr
                JOIN students s ON tr.student_id = s.id
                JOIN users u ON s.user_id = u.id
                JOIN programs p ON tr.target_program_id = p.id
                LEFT JOIN transfer_subjects ts ON ts.request_id = tr.id
                WHERE tr.extraction_reviewed_at IS NULL';
        $params = [];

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
            $sql .= ' AND tr.target_program_id IN (' . implode(',', $placeholders) . ')';
        }

        $sql .= ' GROUP BY tr.id ORDER BY tr.submitted_at ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function markExtractionReviewed(int $requestId, int $committeeUserId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE transfer_requests
             SET extraction_reviewed_at = NOW(), extraction_reviewed_by = :user_id
             WHERE id = :id'
        );
        $stmt->execute(['user_id' => $committeeUserId, 'id' => $requestId]);
    }

    /**
     * Committee overview: one row per target programme with the 3 counters.
     * Only counts requests whose extraction has already been confirmed —
     * requests still sitting in the Extraction Review queue don't count
     * here yet.
     * program_name strips "Honours" and includes the variant (Local /
     * International) since a program name alone isn't unique — the same
     * programme name commonly exists twice (one local, one international
     * variant), which previously showed as two identical-looking rows.
     */
    public static function getProgrammeOverview(): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT p.id AS program_id,
                       CONCAT(
                           TRIM(REPLACE(REPLACE(p.name, " Honours", ""), "Honours ", "")),
                           " — ",
                           CASE WHEN p.variant = "international" THEN "International" ELSE "Local" END
                       ) AS program_name,
                       COUNT(tr.id) AS registered_count,
                       SUM(tr.status IN ("done", "failed")) AS status_done_count,
                       SUM(tr.subject_registration_status = "done") AS subject_registration_done_count
                FROM programs p
                LEFT JOIN transfer_requests tr
                       ON tr.target_program_id = p.id
                      AND tr.extraction_reviewed_at IS NOT NULL
                GROUP BY p.id, p.name, p.variant
                ORDER BY p.name, p.variant';
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * All COMPLETED requests (status = 'done' OR 'failed') across the
     * whole system, with a mapping-progress count — used by the
     * admin/committee "History" pages, and (unfiltered by status)
     * previously also by the SME overview/history split, which now
     * filters status itself in SmeController — see getAllForSme().
     * $allowedProgramIds restricts results to those target programmes
     * (a committee member's accessible programmes, see
     * CommitteeAssignment::getAccessibleProgramIds()); pass null
     * (default) for no restriction — sitewide, admin use.
     */
    public static function getAll(?array $allowedProgramIds = null): array
    {
        $pdo = Database::getConnection();
 
        $where = 'tr.extraction_reviewed_at IS NOT NULL AND tr.status IN ("done", "failed")';
        $params = [];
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
 
        $sql = 'SELECT tr.*, u.first_name, u.last_name, s.student_number,
                       CONCAT(
                           TRIM(REPLACE(REPLACE(p.name, \' Honours\', \'\'), \'Honours \', \'\')),
                           \' — \',
                           CASE WHEN p.variant = \'international\' THEN \'International\' ELSE \'Local\' END
                       ) AS target_program_name,
                       COUNT(ts.id) AS total_subjects,
                       SUM(ts.mapping_status = "validated") AS mapped_subjects
                FROM transfer_requests tr
                JOIN students s ON tr.student_id = s.id
                JOIN users u ON s.user_id = u.id
                JOIN programs p ON tr.target_program_id = p.id
                LEFT JOIN transfer_subjects ts ON ts.request_id = tr.id
                WHERE ' . $where . '
                GROUP BY tr.id
                ORDER BY tr.submitted_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * NOTE: mapped_subjects here is deliberately "any proposal exists"
     * (mapping_status != "pending"), NOT restricted to "validated" —
     * this feeds the SME's own to-do filtering (which requests still
     * need THEIR attention). Restricting it to validated-only would
     * make an already-correctly-proposed subject (just waiting on its
     * 2nd committee signature) keep reappearing in the SME's "Propose
     * Mapping" queue as if nothing had been done, which is wrong. This
     * mapped_subjects is never shown to the user as a literal "X/Y
     * mapped" statistic — see getByProgram()/getAll() for those.
     */
    public static function getAllForSme(int $userId): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT tr.*, u.first_name, u.last_name, s.student_number,
                       CONCAT(
                           TRIM(REPLACE(REPLACE(p.name, \' Honours\', \'\'), \'Honours \', \'\')),
                           \' — \',
                           CASE WHEN p.variant = \'international\' THEN \'International\' ELSE \'Local\' END
                       ) AS target_program_name,
                       COUNT(ts.id) AS total_subjects,
                       SUM(ts.mapping_status != "pending") AS mapped_subjects
                FROM transfer_requests tr
                JOIN students s ON tr.student_id = s.id
                JOIN users u ON s.user_id = u.id
                JOIN programs p ON tr.target_program_id = p.id
                LEFT JOIN transfer_subjects ts ON ts.request_id = tr.id
                WHERE tr.extraction_reviewed_at IS NOT NULL
                  AND EXISTS (
                    SELECT 1 FROM sme_course_assignments sca
                    JOIN courses c ON sca.course_id = c.id
                    WHERE sca.user_id = :user_id AND c.program_id = tr.target_program_id
                )
                GROUP BY tr.id
                ORDER BY tr.submitted_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public static function smeHasAccessToProgram(int $userId, int $programId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM sme_course_assignments sca
             JOIN courses c ON sca.course_id = c.id
             WHERE sca.user_id = :user_id AND c.program_id = :program_id'
        );
        $stmt->execute(['user_id' => $userId, 'program_id' => $programId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function getAllCompleted(?array $allowedProgramIds = null): array
    {
        $pdo = Database::getConnection();

        $where = 'tr.status IN ("done", "failed")';
        $params = [];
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

        $sql = 'SELECT tr.*, u.first_name, u.last_name, s.student_number,
                       CONCAT(
                           TRIM(REPLACE(REPLACE(p.name, \' Honours\', \'\'), \'Honours \', \'\')),
                           \' — \',
                           CASE WHEN p.variant = \'international\' THEN \'International\' ELSE \'Local\' END
                       ) AS target_program_name,
                       GROUP_CONCAT(DISTINCT CASE WHEN fc.id IS NOT NULL THEN CONCAT(fc.first_name, " ", fc.last_name) END SEPARATOR ", ") AS first_committee_names,
                       GROUP_CONCAT(DISTINCT CASE WHEN sc.id IS NOT NULL THEN CONCAT(sc.first_name, " ", sc.last_name) END SEPARATOR ", ") AS second_committee_names
                FROM transfer_requests tr
                JOIN students s ON tr.student_id = s.id
                JOIN users u ON s.user_id = u.id
                JOIN programs p ON tr.target_program_id = p.id
                LEFT JOIN transfer_subjects ts ON ts.request_id = tr.id
                LEFT JOIN users fc ON ts.first_committee_id = fc.id
                LEFT JOIN users sc ON ts.second_committee_id = sc.id
                WHERE ' . $where . '
                GROUP BY tr.id
                ORDER BY tr.validated_date DESC, tr.submitted_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $firstNames = !empty($row['first_committee_names'])
                ? array_values(array_unique(array_filter(explode(', ', $row['first_committee_names']))))
                : [];
            sort($firstNames);
            $row['reviewed_by'] = !empty($firstNames) ? implode(', ', $firstNames) : null;

            $secondNames = !empty($row['second_committee_names'])
                ? array_values(array_unique(array_filter(explode(', ', $row['second_committee_names']))))
                : [];
            sort($secondNames);
            $row['validated_by_names'] = !empty($secondNames) ? implode(', ', $secondNames) : null;
        }
        unset($row);

        return $rows;
    }

    public static function getByProgram(int $programId): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT tr.*, u.first_name, u.last_name, s.student_number,
                       vb.first_name AS validated_by_first_name, vb.last_name AS validated_by_last_name,
                       sb.first_name AS suggested_by_first_name, sb.last_name AS suggested_by_last_name,
                       COUNT(DISTINCT ts.id) AS total_subjects,
                       SUM(ts.mapping_status = "validated") AS mapped_subjects,
                       GROUP_CONCAT(DISTINCT CASE WHEN fc.id IS NOT NULL THEN CONCAT(fc.first_name, " ", fc.last_name) END SEPARATOR ", ") AS first_committee_names,
                       GROUP_CONCAT(DISTINCT CASE WHEN sc.id IS NOT NULL THEN CONCAT(sc.first_name, " ", sc.last_name) END SEPARATOR ", ") AS second_committee_names
                FROM transfer_requests tr
                JOIN students s ON tr.student_id = s.id
                JOIN users u ON s.user_id = u.id
                LEFT JOIN users vb ON tr.validated_by = vb.id
                LEFT JOIN users sb ON tr.suggested_by = sb.id
                LEFT JOIN transfer_subjects ts ON ts.request_id = tr.id
                LEFT JOIN users fc ON ts.first_committee_id = fc.id
                LEFT JOIN users sc ON ts.second_committee_id = sc.id
                WHERE tr.target_program_id = :program_id
                  AND tr.extraction_reviewed_at IS NOT NULL
                  AND tr.status = "in_progress"
                GROUP BY tr.id
                ORDER BY tr.submitted_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['program_id' => $programId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $firstNames = !empty($row['first_committee_names'])
                ? array_values(array_unique(array_filter(explode(', ', $row['first_committee_names']))))
                : [];
            sort($firstNames);
            $row['reviewed_by'] = !empty($firstNames) ? implode(', ', $firstNames) : null;

            $secondNames = !empty($row['second_committee_names'])
                ? array_values(array_unique(array_filter(explode(', ', $row['second_committee_names']))))
                : [];
            sort($secondNames);
            $row['validated_by_names'] = !empty($secondNames) ? implode(', ', $secondNames) : null;
        }
        unset($row);

        return $rows;
    }

    public static function updateSubjectRegistrationStatus(int $requestId, string $status): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE transfer_requests SET subject_registration_status = :status WHERE id = :id'
        );
        $stmt->execute(['status' => $status, 'id' => $requestId]);
    }

    /**
     * Directly marks the whole request as "failed" — used exclusively
     * by the "no equivalent found" flow, once every SME assigned to the
     * request's target programme has confirmed none of their courses
     * match any subject, and a committee member makes the final call.
     * Deliberately bypasses the per-subject validation chain entirely:
     * this is a terminal, request-level verdict, not a per-subject one.
     * Also stamps validated_by/validated_date, same as recomputeStatus()
     * does for "done" — "failed" is just as terminal/processed as
     * "done", so the "Processed On" column shouldn't stay blank for it.
     */
    public static function markFailed(int $requestId, ?int $committeeUserId = null): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE transfer_requests
             SET status = "failed",
                 validated_by = :validated_by,
                 validated_date = :validated_date
             WHERE id = :id'
        );
        $stmt->execute([
            'validated_by' => $committeeUserId,
            'validated_date' => date('Y-m-d'),
            'id' => $requestId,
        ]);
    }

    /**
     * Auto-deduces the overall request status from its subjects:
     * "done" once every subject has reached a TERMINAL outcome —
     * either "validated" (successfully transferred) or
     * "no_equivalent_found" (closed out via the committee's finalize
     * action, see TransferSubject::finalizeUnmappedSubjects()) —
     * otherwise "in_progress". A request can therefore become "done"
     * even when only SOME of its subjects actually transferred; "done"
     * means the review process is complete, not that every credit was
     * approved.
     *
     * EXCEPTION: a request already marked "failed" (see markFailed(),
     * the separate whole-request "nothing transfers at all" path) is
     * left untouched as long as it isn't now fully done. Without this
     * guard, any ordinary subject save (handleUpdate() calls this after
     * every committee submission) would silently flip a failed request
     * back to "in_progress", since the raw subject counts alone can't
     * tell "failed on purpose" apart from "not started yet".
     */
    public static function recomputeStatus(int $requestId, ?int $committeeUserId = null): bool
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) AS total,
                    SUM(mapping_status = "validated") AS validated_count,
                    SUM(mapping_status = "no_equivalent_found") AS no_equivalent_count
             FROM transfer_subjects WHERE request_id = :request_id'
        );
        $stmt->execute(['request_id' => $requestId]);
        $counts = $stmt->fetch();

        $total = (int) $counts['total'];
        $validatedCount = (int) $counts['validated_count'];
        $noEquivalentCount = (int) $counts['no_equivalent_count'];
        $isNowDone = $total > 0 && ($validatedCount + $noEquivalentCount) === $total;

        $current = self::findById($requestId);
        $wasAlreadyDone = ($current['status'] ?? null) === 'done';
        $isCurrentlyFailed = ($current['status'] ?? null) === 'failed';

        if ($isCurrentlyFailed && !$isNowDone) {
            // Already marked failed and nothing changed to un-fail it —
            // leave the status alone instead of silently reverting it
            // to "in_progress" just because a routine save triggered
            // this recompute.
            return false;
        }

        $stmt2 = $pdo->prepare(
            'UPDATE transfer_requests
             SET status = :status,
                 validated_by = :validated_by,
                 validated_date = :validated_date
             WHERE id = :id'
        );
        $stmt2->execute([
            'status' => $isNowDone ? 'done' : 'in_progress',
            'validated_by' => $isNowDone ? $committeeUserId : null,
            'validated_date' => $isNowDone ? date('Y-m-d') : null,
            'id' => $requestId,
        ]);

        return $isNowDone && !$wasAlreadyDone;
    }
}
