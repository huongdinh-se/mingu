<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\NotificationRepository;
use PDO;

final class NotificationService
{
    private NotificationRepository $repo;

    public function __construct(?PDO $pdo = null)
    {
        $this->repo = new NotificationRepository($pdo ?? Database::connection());
    }

    public function send(int $recipientId, string $content): int
    {
        $trimmed = trim($content);
        if ($recipientId <= 0 || $trimmed === '') {
            return 0;
        }
        return $this->repo->create($recipientId, $trimmed);
    }

    /**
     * @param int[] $recipientIds
     */
    public function sendMany(array $recipientIds, string $content): void
    {
        $unique = array_unique(array_filter(array_map('intval', $recipientIds), static fn(int $id): bool => $id > 0));
        foreach ($unique as $id) {
            $this->send($id, $content);
        }
    }

    /**
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public function listForUser(int $userId, int $page, int $perPage = 20): array
    {
        return $this->repo->paginateForRecipient($userId, $page, $perPage);
    }
}
