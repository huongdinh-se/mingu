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



    public function sendMany(array $recipientIds, string $content): void
    {
        $unique = [];
        foreach ($recipientIds as $rawId) {
            $id = (int) $rawId;
            if ($id > 0 && !in_array($id, $unique, true)) {
                $unique[] = $id;
            }
        }
        foreach ($unique as $id) {
            $this->send($id, $content);
        }
    }



    public function listForUser(int $userId, int $page, int $perPage = 20): array
    {
        return $this->repo->paginateForRecipient($userId, $page, $perPage);
    }
}
