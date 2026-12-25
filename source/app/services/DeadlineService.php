<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Labels;
use App\Repositories\TaskRepository;
use PDO;

/**
 * Lazy expiration engine (Section 2.3.5 & 3.1.2).
 * Invoked automatically when relevant lists/pages are accessed; no OS cron required.
 *
 * Subsequent stages plug in their own deadline handlers here.
 */
final class DeadlineService
{
    private PDO $pdo;
    private TaskRepository $tasks;
    private NotificationService $notifications;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->tasks = new TaskRepository($this->pdo);
        $this->notifications = new NotificationService($this->pdo);
    }

    /**
     * Auto-release CLAIMED tasks older than 2 days (48h) back to OPEN shared queue (CN-09).
     */
    public function releaseExpiredTasks(int $days = 2): int
    {
        $expired = $this->tasks->findExpiredClaimed($days);
        if (empty($expired)) {
            return 0;
        }

        $released = 0;
        foreach ($expired as $row) {
            $taskId = (int) $row['id'];
            $this->pdo->beginTransaction();
            try {
                $locked = $this->tasks->findByIdForUpdate($taskId);
                if (
                    $locked !== null
                    && $locked['status'] === 'CLAIMED'
                    && $locked['claimed_at'] !== null
                    && strtotime((string) $locked['claimed_at']) < (time() - ($days * 86400))
                ) {
                    $prevManagerId = $locked['manager_id'] !== null ? (int) $locked['manager_id'] : null;
                    $this->tasks->releaseToOpen($taskId);
                    if ($prevManagerId !== null) {
                        $typeLabel = Labels::get('task_type', (string) $locked['task_type']);
                        $this->notifications->send(
                            $prevManagerId,
                            "Công việc #{$taskId} ({$typeLabel}) đã quá {$days} ngày chưa xử lý và được tự động trả lại danh sách việc chung."
                        );
                    }
                    $released++;
                }
                $this->pdo->commit();
            } catch (\Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                error_log('[MINGU DeadlineService] releaseExpiredTasks error: ' . $e->getMessage());
            }
        }

        return $released;
    }

    /**
     * Auto-credit HELD fund transfers to student wallets after 7 days.
     */
    public function releaseExpiredFundTransfers(int $days = 7): int
    {
        $safeDays = max(1, $days);
        $stmt = $this->pdo->query(
            "SELECT fund_request_id
             FROM escrow_hold
             WHERE fund_request_id IS NOT NULL
               AND status = 'HELD'
               AND created_at < DATE_SUB(NOW(), INTERVAL {$safeDays} DAY)"
        );
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (empty($rows)) {
            return 0;
        }

        $finance = new FinanceService($this->pdo);
        $count = 0;
        foreach ($rows as $reqId) {
            try {
                $res = $finance->releaseFundTransferEscrow((int) $reqId, null, true);
                if ($res['ok']) {
                    $count++;
                }
            } catch (\Throwable $e) {
                error_log('[MINGU DeadlineService] releaseExpiredFundTransfers error: ' . $e->getMessage());
            }
        }
        return $count;
    }

    /**
     * Auto-cancel procedure requests whose PROCEDURE_FEE invoice is overdue & UNPAID.
     */
    public function cancelExpiredProcedureRequests(): int
    {
        $stmt = $this->pdo->query(
            "SELECT pr.id, pr.student_id, pr.invoice_id, p.name AS procedure_name
             FROM procedure_request pr
             INNER JOIN `procedure` p ON p.id = pr.procedure_id
             INNER JOIN invoice i ON i.id = pr.invoice_id
             WHERE pr.status = 'PENDING'
               AND i.invoice_type = 'PROCEDURE_FEE'
               AND i.status = 'UNPAID'
               AND i.due_date < CURDATE()"
        );
        $rows = $stmt->fetchAll();
        if (empty($rows)) {
            return 0;
        }

        $finance = new FinanceService($this->pdo);
        $count = 0;
        foreach ($rows as $r) {
            $this->pdo->beginTransaction();
            try {
                $finance->cancelInvoice((int) $r['invoice_id']);
                $this->pdo->prepare("UPDATE procedure_request SET status = 'CANCELLED' WHERE id = ?")
                    ->execute([(int) $r['id']]);
                $this->tasks->markCancelledByRef('PROCEDURE_REQUEST', (int) $r['id']);
                $this->notifications->send(
                    (int) $r['student_id'],
                    "Yêu cầu thủ tục \"{$r['procedure_name']}\" (#{$r['id']}) đã tự động hủy do quá hạn thanh toán lệ phí."
                );
                $this->pdo->commit();
                $count++;
            } catch (\Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                error_log('[MINGU DeadlineService] cancelExpiredProcedureRequests error: ' . $e->getMessage());
            }
        }
        return $count;
    }

    /**
     * Mark BORROWING print slips past due_date as OVERDUE.
     */
    public function updateOverdueBorrowSlips(): int
    {
        $stmt = $this->pdo->prepare(
            "UPDATE borrow_slip SET status = 'OVERDUE' WHERE status = 'BORROWING' AND due_date < CURDATE()"
        );
        $stmt->execute();
        return $stmt->rowCount();
    }

    /**
     * Auto-expire PENDING electronic borrow requests older than 2 days (CN-30).
     */
    public function expireElectronicBorrowRequests(int $days = 2): int
    {
        $safeDays = max(1, $days);
        $stmt = $this->pdo->query(
            "SELECT id, student_id FROM electronic_borrow_request
             WHERE status = 'PENDING' AND created_at < DATE_SUB(NOW(), INTERVAL {$safeDays} DAY)"
        );
        $rows = $stmt->fetchAll();
        if (empty($rows)) {
            return 0;
        }
        $count = 0;
        foreach ($rows as $r) {
            $this->pdo->prepare("UPDATE electronic_borrow_request SET status = 'EXPIRED' WHERE id = ? AND status = 'PENDING'")
                ->execute([(int) $r['id']]);
            $this->tasks->markCancelledByRef('EBOOK_REQUEST', (int) $r['id']);
            $this->notifications->send(
                (int) $r['student_id'],
                "Yêu cầu mượn tài liệu điện tử #{$r['id']} đã hết hạn do quá {$days} ngày chưa xử lý."
            );
            $count++;
        }
        return $count;
    }

    /**
     * Auto-cancel overdue AWAITING_PAYMENT dorm registrations & invoices.
     */
    public function cancelExpiredDormRegistrations(): int
    {
        $stmt = $this->pdo->query(
            "SELECT rr.id, rr.student_id, rr.invoice_id
             FROM residence_registration rr
             INNER JOIN invoice i ON i.id = rr.invoice_id
             WHERE rr.status = 'AWAITING_PAYMENT'
               AND i.invoice_type = 'DORM_ROOM'
               AND i.status = 'UNPAID'
               AND i.due_date < CURDATE()"
        );
        $rows = $stmt->fetchAll();
        if (empty($rows)) return 0;

        $finance = new FinanceService($this->pdo);
        $count = 0;
        foreach ($rows as $r) {
            $this->pdo->beginTransaction();
            try {
                $finance->cancelInvoice((int) $r['invoice_id']);
                $this->pdo->prepare("UPDATE residence_registration SET status = 'CANCELLED' WHERE id = ?")
                    ->execute([(int) $r['id']]);
                $this->notifications->send(
                    (int) $r['student_id'],
                    "Đăng ký lưu trú #{$r['id']} đã tự động hủy do quá hạn thanh toán hóa đơn tiền phòng."
                );
                $this->pdo->commit();
                $count++;
            } catch (\Throwable $e) {
                if ($this->pdo->inTransaction()) $this->pdo->rollBack();
                error_log('[MINGU DeadlineService] cancelExpiredDormRegistrations error: ' . $e->getMessage());
            }
        }
        return $count;
    }

    /**
     * Cut utilities (is_utilities_cut = 1) for dorm rooms with overdue UNPAID UTILITY invoices.
     */
    public function cutOverdueDormUtilities(): int
    {
        $stmt = $this->pdo->query(
            "SELECT DISTINCT i.dorm_room_id, i.student_id, r.name AS room_name
             FROM invoice i
             INNER JOIN dorm_room r ON r.id = i.dorm_room_id
             WHERE i.invoice_type = 'UTILITY'
               AND i.status = 'UNPAID'
               AND i.due_date < CURDATE()
               AND r.is_utilities_cut = 0"
        );
        $rows = $stmt->fetchAll();
        if (empty($rows)) return 0;

        $count = 0;
        foreach ($rows as $r) {
            $this->pdo->prepare('UPDATE dorm_room SET is_utilities_cut = 1 WHERE id = ?')->execute([(int) $r['dorm_room_id']]);
            $this->notifications->send(
                (int) $r['student_id'],
                "Phòng {$r['room_name']} đã bị ngắt điện, nước do quá hạn thanh toán hóa đơn điện nước."
            );
            $count++;
        }
        return $count;
    }

    /**
     * Enforce Marketplace order_item timeouts (Fig. 2.16 & 2.26):
     * - PENDING > 2 days -> auto-cancel & refund
     * - CONFIRMED > 3 days -> auto-cancel & refund
     * - SHIPPING > 10 days -> auto-cancel & refund
     * - DELIVERED > 7 days -> auto-complete & payout to seller
     */
    public function processExpiredOrderItems(): int
    {
        $market = new MarketService($this->pdo);
        $count = 0;

        $cancelRules = [
            'PENDING'   => 2,
            'CONFIRMED' => 3,
            'SHIPPING'  => 10,
        ];
        foreach ($cancelRules as $status => $days) {
            $stmt = $this->pdo->prepare(
                "SELECT id FROM order_item
                 WHERE status = ? AND status_changed_at < DATE_SUB(NOW(), INTERVAL {$days} DAY)"
            );
            $stmt->execute([$status]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $oiId) {
                $this->pdo->beginTransaction();
                try {
                    $oi = $market->lockOrderItem((int) $oiId);
                    if ($oi !== null && $oi['status'] === $status) {
                        $market->cancelAndRefundOrderItem($oi, "Tự động hủy do quá {$days} ngày ở trạng thái {$status}.");
                        $count++;
                    }
                    $this->pdo->commit();
                } catch (\Throwable $e) {
                    if ($this->pdo->inTransaction()) $this->pdo->rollBack();
                    error_log('[MINGU DeadlineService] order cancel timeout error: ' . $e->getMessage());
                }
            }
        }

        $doneStmt = $this->pdo->query(
            "SELECT id FROM order_item
             WHERE status = 'DELIVERED' AND status_changed_at < DATE_SUB(NOW(), INTERVAL 7 DAY)"
        );
        foreach ($doneStmt->fetchAll(PDO::FETCH_COLUMN) as $oiId) {
            try {
                $res = $market->confirmReceived((int) $oiId, null, true);
                if ($res['ok']) $count++;
            } catch (\Throwable $e) {
                error_log('[MINGU DeadlineService] order auto-complete error: ' . $e->getMessage());
            }
        }

        return $count;
    }

    /**
     * Run all currently active deadline checks.
     *
     * @return array<string, int>
     */
    public function runAll(): array
    {
        return [
            'released_tasks'           => $this->releaseExpiredTasks(2),
            'released_fund_transfers'  => $this->releaseExpiredFundTransfers(7),
            'cancelled_procedure_reqs' => $this->cancelExpiredProcedureRequests(),
            'overdue_borrow_slips'     => $this->updateOverdueBorrowSlips(),
            'expired_ebook_requests'   => $this->expireElectronicBorrowRequests(2),
            'cancelled_dorm_regs'      => $this->cancelExpiredDormRegistrations(),
            'cut_dorm_utilities'       => $this->cutOverdueDormUtilities(),
            'processed_order_items'    => $this->processExpiredOrderItems(),
        ];
    }
}
