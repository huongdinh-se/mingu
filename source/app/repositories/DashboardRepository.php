<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class DashboardRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return array<string, mixed>
     */
    public function studentSummary(int $studentId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM procedure_request WHERE student_id = ? AND status IN ('PENDING', 'PROCESSING')"
        );
        $stmt->execute([$studentId]);
        $activeProcedures = (int) $stmt->fetchColumn();

        $upcomingEvents = (int) $this->pdo->query(
            "SELECT COUNT(*) FROM `event` WHERE status IN ('UPCOMING', 'ONGOING')"
        )->fetchColumn();

        $nextEvent = $this->pdo->query(
            "SELECT name, event_time FROM `event`
             WHERE status IN ('UPCOMING', 'ONGOING')
             ORDER BY event_time ASC LIMIT 1"
        )->fetch() ?: null;

        $wStmt = $this->pdo->prepare('SELECT id, balance FROM wallet WHERE student_id = ? LIMIT 1');
        $wStmt->execute([$studentId]);
        $walletRow = $wStmt->fetch() ?: null;
        $walletBalance = (float) ($walletRow['balance'] ?? 0);

        $walletUpdatedAt = null;
        if ($walletRow !== null) {
            $wtStmt = $this->pdo->prepare(
                "SELECT MAX(created_at) FROM wallet_transaction
                 WHERE wallet_id = ? AND transaction_type IN ('TOP_UP', 'WITHDRAW', 'WITHDRAW_REFUND')"
            );
            $wtStmt->execute([(int) $walletRow['id']]);
            $lastTopUpWithdraw = $wtStmt->fetchColumn();
            if ($lastTopUpWithdraw) {
                $walletUpdatedAt = (string) $lastTopUpWithdraw;
            }
        }

        // Recent real activities from DB
        $pStmt = $this->pdo->prepare(
            "SELECT 'Thủ tục' AS module, p.name AS title, pr.created_at AS created_at,
                    pr.status AS status, 'procedure_request_status' AS label_group
             FROM procedure_request pr
             INNER JOIN `procedure` p ON p.id = pr.procedure_id
             WHERE pr.student_id = ?
             ORDER BY pr.created_at DESC LIMIT 8"
        );
        $pStmt->execute([$studentId]);
        $activities = $pStmt->fetchAll();

        return [
            'active_procedures' => $activeProcedures,
            'upcoming_events'   => $upcomingEvents,
            'next_event'        => $nextEvent,
            'wallet_balance'    => $walletBalance,
            'wallet_updated_at' => $walletUpdatedAt,
            'activities'        => $activities,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function managerSummary(string $managedField): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT status, COUNT(*) AS cnt FROM task WHERE field = ? GROUP BY status"
        );
        $stmt->execute([$managedField]);
        $counts = ['OPEN' => 0, 'CLAIMED' => 0, 'DONE' => 0, 'CANCELLED' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $counts[(string) $row['status']] = (int) $row['cnt'];
        }

        $tStmt = $this->pdo->prepare(
            'SELECT id, task_type, reference_id, status, claimed_at, manager_id
             FROM task WHERE field = ? ORDER BY id DESC LIMIT 10'
        );
        $tStmt->execute([$managedField]);

        return [
            'counts' => $counts,
            'tasks'  => $tStmt->fetchAll(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function adminSummary(): array
    {
        $sql = "SELECT a.status,
                       CASE
                           WHEN adm.id IS NOT NULL THEN 'ADMIN'
                           WHEN m.id IS NOT NULL THEN 'MANAGER'
                           WHEN s.id IS NOT NULL THEN 'STUDENT'
                           ELSE 'UNKNOWN'
                       END AS role,
                       COUNT(*) AS cnt
                FROM account a
                LEFT JOIN student s ON s.id = a.id
                LEFT JOIN manager m ON m.id = a.id
                LEFT JOIN administrator adm ON adm.id = a.id
                GROUP BY a.status, role";

        $stats = [
            'active_total'    => 0,
            'active_students' => 0,
            'active_managers' => 0,
            'locked_total'    => 0,
            'locked_students' => 0,
            'locked_managers' => 0,
        ];

        foreach ($this->pdo->query($sql)->fetchAll() as $row) {
            $cnt = (int) $row['cnt'];
            if ($row['status'] === 'ACTIVE') {
                $stats['active_total'] += $cnt;
                if ($row['role'] === 'STUDENT') $stats['active_students'] += $cnt;
                if ($row['role'] === 'MANAGER') $stats['active_managers'] += $cnt;
            } elseif ($row['status'] === 'LOCKED') {
                $stats['locked_total'] += $cnt;
                if ($row['role'] === 'STUDENT') $stats['locked_students'] += $cnt;
                if ($row['role'] === 'MANAGER') $stats['locked_managers'] += $cnt;
            }
        }

        $pendingReportsCount = (int) $this->pdo->query(
            "SELECT COUNT(*) FROM report WHERE status = 'PENDING'"
        )->fetchColumn();

        $pendingReports = $this->pdo->query(
            "SELECT r.id, r.title, r.field, r.reported_type, r.status, r.created_at, a.full_name AS reporter_name
             FROM report r
             INNER JOIN account a ON a.id = r.reporter_id
             WHERE r.status = 'PENDING'
             ORDER BY r.created_at DESC
             LIMIT 10"
        )->fetchAll();

        return [
            'stats'           => $stats,
            'pending_count'   => $pendingReportsCount,
            'pending_reports' => $pendingReports,
        ];
    }
}
