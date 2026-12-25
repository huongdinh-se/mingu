<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class FinanceRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /** @return array<string, mixed>|null */
    public function findWalletByStudent(int $studentId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM wallet WHERE student_id = ? LIMIT 1');
        $stmt->execute([$studentId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** @return array<string, mixed>|null */
    public function findWalletByStudentForUpdate(int $studentId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM wallet WHERE student_id = ? FOR UPDATE');
        $stmt->execute([$studentId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** @return array<string, mixed>|null */
    public function findWalletByIdForUpdate(int $walletId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM wallet WHERE id = ? FOR UPDATE');
        $stmt->execute([$walletId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function listWalletTransactions(int $walletId, int $limit = 50): array
    {
        $safe = max(1, $limit);
        $stmt = $this->pdo->prepare(
            "SELECT * FROM wallet_transaction
             WHERE wallet_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT {$safe}"
        );
        $stmt->execute([$walletId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listTopUpsByWallet(int $walletId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM top_up_request WHERE wallet_id = ? ORDER BY id DESC LIMIT 30'
        );
        $stmt->execute([$walletId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listWithdrawalsByWallet(int $walletId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM withdrawal_request WHERE wallet_id = ? ORDER BY created_at DESC, id DESC LIMIT 30'
        );
        $stmt->execute([$walletId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listInvoicesByStudent(int $studentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT i.*, r.name AS dorm_room_name
             FROM invoice i
             LEFT JOIN dorm_room r ON r.id = i.dorm_room_id
             WHERE i.student_id = ?
             ORDER BY FIELD(i.status, "UNPAID", "PAID", "CANCELLED"), i.due_date ASC, i.id DESC'
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listIncomingTransfersForStudent(int $studentId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT fr.*, eh.id AS escrow_hold_id, eh.status AS escrow_status, eh.created_at AS escrow_created_at,
                    a.full_name AS creator_name
             FROM fund_request fr
             INNER JOIN escrow_hold eh ON eh.fund_request_id = fr.id
             INNER JOIN account a ON a.id = fr.creator_id
             WHERE fr.recipient_id = ? AND fr.request_type = 'TRANSFER'
             ORDER BY fr.id DESC"
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    public function hasUnpaidInvoice(int $studentId, string $invoiceType): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT 1 FROM invoice WHERE student_id = ? AND invoice_type = ? AND status = 'UNPAID' LIMIT 1"
        );
        $stmt->execute([$studentId, $invoiceType]);
        return $stmt->fetchColumn() !== false;
    }

    /** @return array<string, mixed>|null */
    public function findFundForUpdate(int $fundId = 1): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM fund WHERE id = ? FOR UPDATE');
        $stmt->execute([$fundId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** @return array<string, mixed>|null */
    public function findFund(int $fundId = 1): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM fund WHERE id = ? LIMIT 1');
        $stmt->execute([$fundId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function listFundTransactions(int $fundId = 1, int $limit = 50): array
    {
        $safe = max(1, $limit);
        $stmt = $this->pdo->prepare(
            "SELECT * FROM fund_transaction
             WHERE fund_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT {$safe}"
        );
        $stmt->execute([$fundId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listTopUpsForManager(int $limit = 50): array
    {
        $safe = max(1, $limit);
        return $this->pdo->query(
            "SELECT tr.*, w.student_id, a.full_name AS student_name, a.vku_email AS student_email,
                    t.id AS task_id, t.status AS task_status, t.manager_id AS task_manager_id
             FROM top_up_request tr
             INNER JOIN wallet w ON w.id = tr.wallet_id
             INNER JOIN account a ON a.id = w.student_id
             LEFT JOIN task t ON t.task_type = 'TOP_UP' AND t.reference_id = tr.id
             ORDER BY FIELD(tr.status, 'PENDING', 'APPROVED', 'REJECTED'), tr.id DESC
             LIMIT {$safe}"
        )->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listWithdrawalsForManager(int $limit = 50): array
    {
        $safe = max(1, $limit);
        return $this->pdo->query(
            "SELECT wr.*, w.student_id, a.full_name AS student_name, a.vku_email AS student_email,
                    t.id AS task_id, t.status AS task_status, t.manager_id AS task_manager_id
             FROM withdrawal_request wr
             INNER JOIN wallet w ON w.id = wr.wallet_id
             INNER JOIN account a ON a.id = w.student_id
             LEFT JOIN task t ON t.task_type = 'WITHDRAWAL' AND t.reference_id = wr.id
             ORDER BY FIELD(wr.status, 'PENDING', 'APPROVED', 'REJECTED'), wr.id DESC
             LIMIT {$safe}"
        )->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listFundRequestsForManager(int $limit = 50): array
    {
        $safe = max(1, $limit);
        return $this->pdo->query(
            "SELECT fr.*,
                    c.full_name AS creator_name,
                    rv.full_name AS reviewer_name,
                    rc.full_name AS recipient_name,
                    rc.vku_email AS recipient_email,
                    eh.status AS escrow_status,
                    t.id AS task_id, t.status AS task_status, t.manager_id AS task_manager_id
             FROM fund_request fr
             INNER JOIN account c ON c.id = fr.creator_id
             LEFT JOIN account rv ON rv.id = fr.reviewer_id
             LEFT JOIN account rc ON rc.id = fr.recipient_id
             LEFT JOIN escrow_hold eh ON eh.fund_request_id = fr.id
             LEFT JOIN task t ON t.task_type = 'FUND_REQUEST' AND t.reference_id = fr.id
             ORDER BY FIELD(fr.status, 'PENDING', 'APPROVED', 'CONFIRMED', 'REJECTED'), fr.id DESC
             LIMIT {$safe}"
        )->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listStudentsForTransfer(): array
    {
        return $this->pdo->query(
            "SELECT a.id, a.full_name, a.vku_email, c.name AS class_name
             FROM student s
             INNER JOIN account a ON a.id = s.id
             INNER JOIN class_room c ON c.id = s.class_room_id
             ORDER BY a.full_name ASC"
        )->fetchAll();
    }
}
