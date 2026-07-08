<?php
require_once __DIR__ . '/../config/database.php';

class Document
{
    public static function create(int $requestId, string $documentType, string $filePath): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO documents (request_id, document_type, file_path)
             VALUES (:request_id, :document_type, :file_path)'
        );
        $stmt->execute([
            'request_id' => $requestId,
            'document_type' => $documentType,
            'file_path' => $filePath,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function getByRequest(int $requestId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM documents WHERE request_id = :request_id');
        $stmt->execute(['request_id' => $requestId]);
        return $stmt->fetchAll();
    }
}
