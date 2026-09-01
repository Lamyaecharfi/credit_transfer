<?php
require_once __DIR__ . '/../config/database.php';

class Stats
{
    /**
     * Global counts for the admin visual dashboard. Includes both the
     * shared catalog counts (see getCatalogStats()) and admin-only
     * figures (students, requests, departments, committee assignments).
     */
    public static function getAdminStats(): array
    {
        $pdo = Database::getConnection();
        return array_merge(self::getCatalogStats(), [
            'students' => (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn(),
            'total_requests' => (int) $pdo->query("SELECT COUNT(*) FROM transfer_requests WHERE extraction_reviewed_at IS NOT NULL AND status = 'in_progress'")->fetchColumn(),
            'done_requests' => (int) $pdo->query("SELECT COUNT(*) FROM transfer_requests WHERE status IN ('done', 'failed')")->fetchColumn(),
            'pending_sitewide' => (int) $pdo->query("SELECT COUNT(*) FROM transfer_subjects WHERE mapping_status = 'pending'")->fetchColumn(),
            'departments' => (int) $pdo->query('SELECT COUNT(*) FROM departments')->fetchColumn(),
            'committee_assignments' => (int) $pdo->query('SELECT COUNT(*) FROM committee_department_assignments')->fetchColumn(),
            'extraction_review' => (int) $pdo->query('SELECT COUNT(*) FROM transfer_requests WHERE extraction_reviewed_at IS NULL')->fetchColumn(),
            'committee_accounts' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'committee'")->fetchColumn(),
        ]);
    }

    /**
     * Catalog counts shared by BOTH the admin and committee dashboards,
     * since committee members can now also manage institutions,
     * programs, courses, and SME accounts/directory/assignments.
     * Departments and Committee Assignments are intentionally excluded
     * here — those stay admin-only, see getAdminStats().
     */
    public static function getCatalogStats(): array
    {
        $pdo = Database::getConnection();
        return [
            'institutions' => (int) $pdo->query('SELECT COUNT(*) FROM institutions')->fetchColumn(),
            'programs' => (int) $pdo->query('SELECT COUNT(*) FROM programs')->fetchColumn(),
            'courses' => (int) $pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn(),
            'courses_with_syllabus' => (int) $pdo->query('SELECT COUNT(*) FROM courses WHERE syllabus IS NOT NULL AND syllabus != ""')->fetchColumn(),
            'sme_users' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'sme'")->fetchColumn(),
            'sme_assignments' => (int) $pdo->query('SELECT COUNT(*) FROM sme_course_assignments')->fetchColumn(),
        ];
    }

    /**
     * Overall status split across ALL requests (for a pie/donut chart),
     * used by both the admin and committee visual dashboards.
     * $allowedProgramIds restricts this to a committee member's
     * accessible programmes; pass null (default) for no restriction
     * (admin, or before this feature is fully wired up).
     */
    public static function getRequestStatusBreakdown(?array $allowedProgramIds = null): array
    {
        $pdo = Database::getConnection();

        $filter = self::buildProgramFilterClause($allowedProgramIds, 'target_program_id');
        if ($filter === null) {
            return ['done' => 0, 'in_progress' => 0];
        }

        [$programSql, $programParams] = $filter;

        $sql = "SELECT
                    SUM(status = 'done') AS done_count,
                    SUM(status = 'in_progress') AS in_progress_count
                FROM transfer_requests
                WHERE $programSql";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($programParams);
        $row = $stmt->fetch();
        return [
            'done' => (int) ($row['done_count'] ?? 0),
            'in_progress' => (int) ($row['in_progress_count'] ?? 0),
        ];
    }

    /**
     * SME-specific counts: how many mappings this SME has proposed in
     * total, how many of those have been validated by the committee,
     * and how many requests are fully "done" (status = 'done') within
     * a programme where this SME has at least one course — the
     * "History" dashboard stat.
     */
    public static function getSmeStats(int $userId): array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM transfer_subjects WHERE mapped_by = :user_id');
        $stmt->execute(['user_id' => $userId]);
        $mappedByMe = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT
                SUM(mapping_status = 'validated' AND confirmed_by IS NOT NULL) AS validated_count
             FROM transfer_subjects WHERE mapped_by = :user_id"
        );
        $stmt->execute(['user_id' => $userId]);
        $validatedOfMine = (int) $stmt->fetchColumn();

        // Matches SmeController::history() exactly: "done" requests
        // (any request in a programme this SME has a course in), PLUS
        // "failed" requests ONLY where this specific SME personally
        // confirmed "no match" via sme_no_match_confirmations — not
        // every failed request in an accessible programme.
        $stmt = $pdo->prepare(
            "SELECT COUNT(DISTINCT tr.id) FROM transfer_requests tr
             WHERE (
                 tr.status = 'done'
                 AND EXISTS (
                     SELECT 1 FROM sme_course_assignments sca
                     JOIN courses c ON sca.course_id = c.id
                     WHERE sca.user_id = :user_id AND c.program_id = tr.target_program_id
                 )
             ) OR (
                 tr.status = 'failed'
                 AND EXISTS (
                     SELECT 1 FROM sme_no_match_confirmations snmc
                     WHERE snmc.request_id = tr.id AND snmc.user_id = :user_id2
                 )
             )"
        );
        $stmt->execute(['user_id' => $userId, 'user_id2' => $userId]);
        $historyCount = (int) $stmt->fetchColumn();

        return [
            'mapped_by_me' => $mappedByMe,
            'validated_of_mine' => $validatedOfMine,
            'history_count' => $historyCount,
        ];
    }

    /**
     * Committee-specific counts, based on the 2-signature workflow.
     * $allowedProgramIds restricts every count to subjects/requests
     * whose target programme is one of those — see
     * CommitteeAssignment::getAccessibleProgramIds(). Pass null for no
     * restriction (kept as the default so nothing breaks if a caller
     * hasn't been updated to pass it yet).
     *
     *  - awaiting_validation / proposed_by_others / my_proposed /
     *    my_verified / validated: see original docblock below (subject-
     *    level, 2-committee-signature workflow).
     *  - extraction_review: requests submitted by students but not yet
     *    confirmed by any committee member on the Extraction Review
     *    screen (extraction_reviewed_at IS NULL) — invisible everywhere
     *    else (Overview, SME) until that happens. NOT filtered to "mine"
     *    since any committee member in the department can pick one up.
     *  - completed: requests fully validated (status = 'done', i.e.
     *    every subject has 2 different committee signatures) within
     *    this committee member's accessible programmes only — never
     *    other departments'.
     */
    public static function getCommitteeStats(int $userId, ?array $allowedProgramIds = null): array
    {
        $pdo = Database::getConnection();

        $filter = self::buildProgramFilterClause($allowedProgramIds, 'tr.target_program_id');
        if ($filter === null) {
            return [
                'awaiting_validation' => 0,
                'proposed_by_others' => 0,
                'my_proposed' => 0,
                'my_verified' => 0,
                'validated' => 0,
                'extraction_review' => 0,
                'completed' => 0,
                'total_requests' => 0,
            ];
        }

        [$programSql, $programParams] = $filter;

        $sql = "SELECT COUNT(*) FROM transfer_subjects ts
                JOIN transfer_requests tr ON ts.request_id = tr.id
                WHERE (ts.mapping_status = 'suggested'
                       OR (ts.mapping_status = 'first_confirmed' AND ts.first_committee_id != :user_id))
                  AND $programSql";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge(['user_id' => $userId], $programParams));
        $awaitingValidation = (int) $stmt->fetchColumn();

        $sql = "SELECT COUNT(*) FROM transfer_subjects ts
                JOIN transfer_requests tr ON ts.request_id = tr.id
                WHERE ts.mapping_status = 'first_confirmed'
                  AND ts.first_committee_id IS NOT NULL
                  AND ts.first_committee_id != :user_id
                  AND $programSql";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge(['user_id' => $userId], $programParams));
        $proposedByOthers = (int) $stmt->fetchColumn();

        $sql = "SELECT COUNT(*) FROM transfer_subjects ts
                JOIN transfer_requests tr ON ts.request_id = tr.id
                WHERE ts.first_committee_id = :user_id AND ts.mapped_by = :user_id2
                  AND $programSql";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge(['user_id' => $userId, 'user_id2' => $userId], $programParams));
        $myProposed = (int) $stmt->fetchColumn();

        $sql = "SELECT COUNT(*) FROM transfer_subjects ts
                JOIN transfer_requests tr ON ts.request_id = tr.id
                WHERE ts.first_committee_id = :user_id AND ts.mapped_by IS NOT NULL AND ts.mapped_by != :user_id2
                  AND $programSql";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge(['user_id' => $userId, 'user_id2' => $userId], $programParams));
        $myVerified = (int) $stmt->fetchColumn();

        $sql = "SELECT COUNT(*) FROM transfer_subjects ts
                JOIN transfer_requests tr ON ts.request_id = tr.id
                WHERE ts.mapping_status = 'validated'
                  AND $programSql";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($programParams);
        $validated = (int) $stmt->fetchColumn();

        // Extraction Review queue: requests not yet confirmed by any
        // committee member, restricted to accessible programmes.
        $extractionFilter = self::buildProgramFilterClause($allowedProgramIds, 'target_program_id');
        [$extractionProgramSql, $extractionProgramParams] = $extractionFilter;
        $sql = "SELECT COUNT(*) FROM transfer_requests
                WHERE extraction_reviewed_at IS NULL
                  AND $extractionProgramSql";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($extractionProgramParams);
        $extractionReview = (int) $stmt->fetchColumn();

        // Completed requests (status = 'done' OR 'failed' — both are
        // terminal, the committee is finished acting on them),
        // restricted to this committee member's accessible programmes
        // only.
        $completedFilter = self::buildProgramFilterClause($allowedProgramIds, 'target_program_id');
        [$completedProgramSql, $completedProgramParams] = $completedFilter;
        $sql = "SELECT COUNT(*) FROM transfer_requests
                WHERE status IN ('done', 'failed')
                  AND $completedProgramSql";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($completedProgramParams);
        $completed = (int) $stmt->fetchColumn();

        // Total requests within this committee member's accessible
        // programmes, restricted to extraction-reviewed AND still
        // "in_progress" ones — once a request reaches a terminal state
        // (done/validated, done/partial-with-no-equivalent, or failed),
        // it's tracked via "Completed Requests"/"History" instead and
        // should stop counting here.
        $totalFilter = self::buildProgramFilterClause($allowedProgramIds, 'target_program_id');
        [$totalProgramSql, $totalProgramParams] = $totalFilter;
        $sql = "SELECT COUNT(*) FROM transfer_requests WHERE extraction_reviewed_at IS NOT NULL AND status = 'in_progress' AND $totalProgramSql";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($totalProgramParams);
        $totalRequests = (int) $stmt->fetchColumn();

        return [
            'awaiting_validation' => $awaitingValidation,
            'proposed_by_others' => $proposedByOthers,
            'my_proposed' => $myProposed,
            'my_verified' => $myVerified,
            'validated' => $validated,
            'extraction_review' => $extractionReview,
            'completed' => $completed,
            'total_requests' => $totalRequests,
        ];
    }

    /**
     * Builds a safe "<column> IN (...)" SQL fragment (plus matching
     * bound params) from a list of allowed programme ids. Returns null
     * when $allowedProgramIds is an empty array (the committee member
     * has access to NO programme at all) so the caller can
     * short-circuit to all-zero results instead of running an invalid
     * empty "IN ()" query. Returns a permissive "1=1" clause when
     * $allowedProgramIds is null (no restriction).
     */
    private static function buildProgramFilterClause(?array $allowedProgramIds, string $column): ?array
    {
        if ($allowedProgramIds === null) {
            return ['1=1', []];
        }

        if (empty($allowedProgramIds)) {
            return null;
        }

        $params = [];
        $placeholders = [];
        foreach (array_values($allowedProgramIds) as $i => $programId) {
            $key = 'prog' . $i;
            $placeholders[] = ':' . $key;
            $params[$key] = (int) $programId;
        }

        return [$column . ' IN (' . implode(',', $placeholders) . ')', $params];
    }
}