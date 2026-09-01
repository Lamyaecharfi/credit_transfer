<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Course.php';

class Program
{
    public static function getAllWithInstitution(): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT programs.*, institutions.name AS institution_name
                FROM programs
                JOIN institutions ON programs.institution_id = institutions.id
                ORDER BY institutions.name, programs.name, programs.variant';
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll();
    }
        /**
     * Display-only formatting: strips "Honours" from the name and
     * appends the variant as "Local"/"International". Deliberately a
     * separate helper rather than baked into the SQL of
     * getAllWithInstitution()/findById() — those two feed the EDIT
     * form (edit_program.php), which needs the raw, untouched name to
     * edit correctly; transforming it there would silently corrupt the
     * stored name the next time someone saves an edit. Use this only
     * in read-only listing/browsing views.
     */
    public static function displayName(string $name, string $variant): string
    {
        $stripped = str_replace([' Honours', 'Honours '], '', $name);
        $stripped = trim(str_replace('  ', ' ', $stripped));
        $variantLabel = $variant === 'international' ? 'International' : 'Local';
        return $stripped . ' — ' . $variantLabel;
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT programs.*, institutions.name AS institution_name
             FROM programs
             JOIN institutions ON programs.institution_id = institutions.id
             WHERE programs.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public static function create(int $institutionId, string $name, string $variant, int $mqfLevel, int $creditsRequired): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO programs (institution_id, name, variant, mqf_level, credits_required)
             VALUES (:institution_id, :name, :variant, :mqf_level, :credits_required)'
        );
        $stmt->execute([
            'institution_id' => $institutionId,
            'name' => $name,
            'variant' => $variant,
            'mqf_level' => $mqfLevel,
            'credits_required' => $creditsRequired,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, int $institutionId, string $name, string $variant, int $mqfLevel, int $creditsRequired): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE programs SET institution_id = :institution_id, name = :name, variant = :variant,
                mqf_level = :mqf_level, credits_required = :credits_required
             WHERE id = :id'
        );
        $stmt->execute([
            'institution_id' => $institutionId,
            'name' => $name,
            'variant' => $variant,
            'mqf_level' => $mqfLevel,
            'credits_required' => $creditsRequired,
            'id' => $id,
        ]);
    }

    /**
     * Deletes a program, cascading to every course under it (each course
     * cascades its own SME assignments and unlinks any transfer-subject
     * mappings — see Course::delete()).
     *
     * SAFETY: refuses to delete a program that already has real, actual
     * student transfer requests targeting it (transfer_requests.target_
     * program_id) — those represent submitted academic transfer records,
     * not catalog data, and deleting the program would orphan them.
     * Returns ['deleted' => bool, 'reason' => string|null].
     */
    public static function delete(int $id): array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM transfer_requests WHERE target_program_id = :id');
        $stmt->execute(['id' => $id]);
        $requestCount = (int) $stmt->fetchColumn();

        if ($requestCount > 0) {
            return [
                'deleted' => false,
                'reason' => "Cannot delete: $requestCount transfer request(s) already target this program. " .
                    'Those are real student submissions and are not removed automatically.',
            ];
        }

        $stmt = $pdo->prepare('SELECT id FROM courses WHERE program_id = :id');
        $stmt->execute(['id' => $id]);
        $courseIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($courseIds as $courseId) {
            Course::delete((int) $courseId);
        }

        $stmt = $pdo->prepare('DELETE FROM programs WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return ['deleted' => true, 'reason' => null];
    }
}
