<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/SmeAssignment.php';

/**
 * Tracks the "None of my assigned courses match any subject on this
 * request" confirmation an SME can submit per request. Once every SME
 * assigned to the request's target programme has confirmed, the
 * committee is notified and gains the ability to mark the whole
 * request as "failed" (see CommitteeController::handleMarkFailed()).
 */
class SmeNoMatchConfirmation
{
    /**
     * Records one SME's confirmation for one request. Idempotent: the
     * UNIQUE(request_id, user_id) key means a resubmission is silently
     * ignored instead of erroring or duplicating.
     */
    public static function create(int $requestId, int $userId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO sme_no_match_confirmations (request_id, user_id) VALUES (:request_id, :user_id)'
        );
        $stmt->execute(['request_id' => $requestId, 'user_id' => $userId]);
    }

    public static function hasConfirmed(int $requestId, int $userId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM sme_no_match_confirmations WHERE request_id = :request_id AND user_id = :user_id'
        );
        $stmt->execute(['request_id' => $requestId, 'user_id' => $userId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function countForRequest(int $requestId): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM sme_no_match_confirmations WHERE request_id = :request_id');
        $stmt->execute(['request_id' => $requestId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * True once EVERY SME with at least one course assigned in the
     * given programme has confirmed "no match" for this specific
     * request. An empty SME roster for the programme returns false —
     * there's nothing meaningful to confirm, so the committee's
     * "mark as failed" action never appears in that edge case.
     */
    public static function allConfirmedForProgram(int $requestId, int $programId): bool
    {
        $allSmeIds = SmeAssignment::getDistinctSmeUserIdsForProgram($programId);
        if (empty($allSmeIds)) {
            return false;
        }
        return self::countForRequest($requestId) >= count($allSmeIds);
    }
}
