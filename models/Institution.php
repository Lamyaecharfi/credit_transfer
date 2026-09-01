<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Program.php';

class Institution
{
    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT * FROM institutions ORDER BY name');
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM institutions WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public static function create(string $name, string $country, string $accreditationStatus, ?string $mqaReference): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO institutions (name, country, mqa_accreditation_status, mqa_reference, last_verified_date)
             VALUES (:name, :country, :status, :reference, CURDATE())'
        );
        $stmt->execute([
            'name' => $name,
            'country' => $country,
            'status' => $accreditationStatus,
            'reference' => $mqaReference !== '' ? $mqaReference : null,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, string $name, string $country, string $accreditationStatus, ?string $mqaReference): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE institutions SET name = :name, country = :country,
                mqa_accreditation_status = :status, mqa_reference = :reference
             WHERE id = :id'
        );
        $stmt->execute([
            'name' => $name,
            'country' => $country,
            'status' => $accreditationStatus,
            'reference' => $mqaReference !== '' ? $mqaReference : null,
            'id' => $id,
        ]);
    }

    /**
     * Deletes an institution, cascading to every program under it (each
     * program cascades its own courses — see Program::delete()).
     *
     * SAFETY: if ANY of its programs is blocked from deletion (because it
     * has real student transfer requests against it — see Program::
     * delete()), the WHOLE institution deletion is aborted and nothing is
     * changed, rather than partially deleting some programs and leaving
     * others behind. Returns ['deleted' => bool, 'reason' => string|null].
     */
    public static function delete(int $id): array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('SELECT id FROM programs WHERE institution_id = :id');
        $stmt->execute(['id' => $id]);
        $programIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Dry-run check first: make sure every program CAN be deleted
        // before deleting any of them, so we never end up half-cascaded.
        foreach ($programIds as $programId) {
            $stmt2 = $pdo->prepare('SELECT COUNT(*) FROM transfer_requests WHERE target_program_id = :id');
            $stmt2->execute(['id' => $programId]);
            if ((int) $stmt2->fetchColumn() > 0) {
                return [
                    'deleted' => false,
                    'reason' => 'Cannot delete: at least one program of this institution has real student ' .
                        'transfer requests against it. Nothing was deleted.',
                ];
            }
        }

        foreach ($programIds as $programId) {
            Program::delete((int) $programId);
        }

        $stmt = $pdo->prepare('DELETE FROM institutions WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return ['deleted' => true, 'reason' => null];
    }
}
