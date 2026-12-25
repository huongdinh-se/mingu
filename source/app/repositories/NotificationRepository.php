<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class NotificationRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function create(int $recipientId, string $content): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO notification (recipient_id, content, created_at) VALUES (?, ?, NOW())'
        );
        $stmt->execute([$recipientId, $content]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public function paginateForRecipient(int $recipientId, int $page, int $perPage = 20): array
    {
        $cStmt = $this->pdo->prepare('SELECT COUNT(*) FROM notification WHERE recipient_id = ?');
        $cStmt->execute([$recipientId]);
        $total = (int) $cStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $dStmt = $this->pdo->prepare(
            "SELECT id, recipient_id, content, created_at
             FROM notification
             WHERE recipient_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $dStmt->execute([$recipientId]);

        return [
            'rows'  => $dStmt->fetchAll(),
            'total' => $total,
        ];
    }

    public function countForRecipient(int $recipientId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM notification WHERE recipient_id = ?');
        $stmt->execute([$recipientId]);
        return (int) $stmt->fetchColumn();
    }
}
