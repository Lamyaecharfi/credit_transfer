<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/SmeAssignment.php';

/**
 * Tracks the "I've finished mapping — nothing left for me to map on
 * this request" confirmation an SME can submit per request,
 * REGARDLESS of whether they actually proposed a mapping. Once every
 * SME assigned to the request's target programme has confirmed, the
 * committee is notified and gains the ability to finalize the
 * request: every subject still sitting at "pending" (nobody ever
 * proposed anything for it) gets closed out as "no_equivalent_found"
 * — see TransferSubject::finalizeUnmappedSubjects().
 */
class SmeMappingDoneConfirmation
{
    public static function create(int $requestId, int $userId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO sme_mapping_done_confirmations (request_id, user_id) VALUES (:request_id, :user_id)'
        );
        $stmt->execute(['request_id' => $requestId, 'user_id' => $userId]);
    }

    public static function hasConfirmed(int $requestId, int $userId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM sme_mapping_done_confirmations WHERE request_id = :request_id AND user_id = :user_id'
        );
        $stmt->execute(['request_id' => $requestId, 'user_id' => $userId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function countForRequest(int $requestId): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM sme_mapping_done_confirmations WHERE request_id = :request_id');
        $stmt->execute(['request_id' => $requestId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * True once EVERY SME with at least one course assigned in the
     * given programme has confirmed they're done mapping this request.
     * An empty SME roster returns false — nothing to confirm, so the
     * committee's finalize action never appears in that edge case.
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
