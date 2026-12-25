<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class TaskRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * Find a task by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*, a.full_name AS manager_name, a.vku_email AS manager_email
             FROM task t
             LEFT JOIN account a ON a.id = t.manager_id
             WHERE t.id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Lock a task row inside an active transaction.
     *
     * @return array<string, mixed>|null
     */
    public function findByIdForUpdate(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM task WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function create(string $field, string $taskType, int $referenceId, string $status = 'OPEN'): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO task (manager_id, field, task_type, reference_id, status, claimed_at)
             VALUES (NULL, ?, ?, ?, ?, NULL)'
        );
        $stmt->execute([$field, $taskType, $referenceId, $status]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * List tasks in a manager's assigned field (supports shared OPEN queue or manager's own CLAIMED/DONE tasks).
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public function paginateForManager(
        string $field,
        int $managerId,
        string $scope,
        string $taskType,
        string $status,
        int $page,
        int $perPage = 20
    ): array {
        $where = ['t.field = ?'];
        $params = [$field];

        if ($scope === 'mine') {
            $where[] = 't.manager_id = ?';
            $params[] = $managerId;
        } else {
            // Shared queue shows OPEN tasks by default
            $where[] = "t.status = 'OPEN'";
        }

        if ($taskType !== '') {
            $where[] = 't.task_type = ?';
            $params[] = $taskType;
        }
        if ($scope === 'mine' && $status !== '' && in_array($status, ['CLAIMED', 'DONE', 'CANCELLED'], true)) {
            $where[] = 't.status = ?';
            $params[] = $status;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $cStmt = $this->pdo->prepare("SELECT COUNT(*) FROM task t {$whereSql}");
        $cStmt->execute($params);
        $total = (int) $cStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $dStmt = $this->pdo->prepare(
            "SELECT t.*, a.full_name AS manager_name
             FROM task t
             LEFT JOIN account a ON a.id = t.manager_id
             {$whereSql}
             ORDER BY t.id DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $dStmt->execute($params);

        return [
            'rows'  => $dStmt->fetchAll(),
            'total' => $total,
        ];
    }

    /**
     * List CLAIMED tasks across all fields for Admin reclaim screen (UC-10).
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public function paginateClaimedForAdmin(string $field, string $taskType, int $page, int $perPage = 20): array
    {
        $where = ["t.status = 'CLAIMED'"];
        $params = [];

        if ($field !== '') {
            $where[] = 't.field = ?';
            $params[] = $field;
        }
        if ($taskType !== '') {
            $where[] = 't.task_type = ?';
            $params[] = $taskType;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $cStmt = $this->pdo->prepare("SELECT COUNT(*) FROM task t {$whereSql}");
        $cStmt->execute($params);
        $total = (int) $cStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $dStmt = $this->pdo->prepare(
            "SELECT t.*, a.full_name AS manager_name, a.vku_email AS manager_email
             FROM task t
             LEFT JOIN account a ON a.id = t.manager_id
             {$whereSql}
             ORDER BY t.claimed_at ASC, t.id ASC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $dStmt->execute($params);

        return [
            'rows'  => $dStmt->fetchAll(),
            'total' => $total,
        ];
    }

    public function claim(int $taskId, int $managerId): void
    {
        $this->pdo->prepare(
            "UPDATE task
             SET manager_id = ?, status = 'CLAIMED', claimed_at = NOW()
             WHERE id = ? AND status = 'OPEN'"
        )->execute([$managerId, $taskId]);
    }

    public function releaseToOpen(int $taskId): void
    {
        $this->pdo->prepare(
            "UPDATE task
             SET manager_id = NULL, status = 'OPEN', claimed_at = NULL
             WHERE id = ?"
        )->execute([$taskId]);
    }

    public function markDoneByRef(string $taskType, int $referenceId): void
    {
        $this->pdo->prepare(
            "UPDATE task SET status = 'DONE' WHERE task_type = ? AND reference_id = ? AND status IN ('OPEN', 'CLAIMED')"
        )->execute([$taskType, $referenceId]);
    }

    public function markCancelledByRef(string $taskType, int $referenceId): void
    {
        $this->pdo->prepare(
            "UPDATE task SET status = 'CANCELLED' WHERE task_type = ? AND reference_id = ? AND status IN ('OPEN', 'CLAIMED')"
        )->execute([$taskType, $referenceId]);
    }

    /**
     * Find all tasks claimed more than $days days ago (strictly > 2 days = > 48 hours).
     *
     * @return array<int, array<string, mixed>>
     */
    public function findExpiredClaimed(int $days = 2): array
    {
        $safeDays = max(1, $days);
        $stmt = $this->pdo->prepare(
            "SELECT id, manager_id, field, task_type, reference_id, claimed_at
             FROM task
             WHERE status = 'CLAIMED'
               AND claimed_at IS NOT NULL
               AND claimed_at < DATE_SUB(NOW(), INTERVAL {$safeDays} DAY)"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, int>
     */
    public function countByStatusForField(string $field): array
    {
        $stmt = $this->pdo->prepare('SELECT status, COUNT(*) AS cnt FROM task WHERE field = ? GROUP BY status');
        $stmt->execute([$field]);
        $counts = ['OPEN' => 0, 'CLAIMED' => 0, 'DONE' => 0, 'CANCELLED' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $counts[(string) $row['status']] = (int) $row['cnt'];
        }
        return $counts;
    }

    /**
     * @return array<string, int>
     */
    public function countMineForManager(string $field, int $managerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT status, COUNT(*) AS cnt FROM task WHERE field = ? AND manager_id = ? GROUP BY status'
        );
        $stmt->execute([$field, $managerId]);
        $counts = ['CLAIMED' => 0, 'DONE' => 0, 'CANCELLED' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $counts[(string) $row['status']] = (int) $row['cnt'];
        }
        return $counts;
    }
}
