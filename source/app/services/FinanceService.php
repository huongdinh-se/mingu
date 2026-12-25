<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Labels;
use App\Repositories\FinanceRepository;
use App\Repositories\TaskRepository;
use PDO;
use RuntimeException;

final class FinanceService
{
    public const FUND_ID = 1;

    private PDO $pdo;
    private FinanceRepository $repo;
    private TaskRepository $tasks;
    private NotificationService $notifications;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->repo = new FinanceRepository($this->pdo);
        $this->tasks = new TaskRepository($this->pdo);
        $this->notifications = new NotificationService($this->pdo);
    }

    // =========================================================================
    // UC-12 & UC-16: WALLET TOP-UP
    // =========================================================================

    /**
     * @return array{ok: bool, error?: string, id?: int}
     */
    public function submitTopUp(int $studentId, float $amount, string $bankTxCode, string $billImageUrl): array
    {
        $code = trim($bankTxCode);
        if ($amount <= 0) {
            return ['ok' => false, 'error' => 'Số tiền nạp phải lớn hơn 0.'];
        }
        if ($code === '' || mb_strlen($code, 'UTF-8') > 100) {
            return ['ok' => false, 'error' => 'Mã giao dịch ngân hàng không hợp lệ.'];
        }
        if ($billImageUrl === '') {
            return ['ok' => false, 'error' => 'Vui lòng tải ảnh chứng từ chuyển khoản.'];
        }

        // Check duplicate bank_transaction_code before starting
        $dup = $this->pdo->prepare('SELECT 1 FROM top_up_request WHERE bank_transaction_code = ? LIMIT 1');
        $dup->execute([$code]);
        if ($dup->fetchColumn() !== false) {
            return ['ok' => false, 'error' => 'Mã giao dịch ngân hàng đã được sử dụng.'];
        }

        $this->pdo->beginTransaction();
        try {
            $wallet = $this->repo->findWalletByStudent($studentId);
            if ($wallet === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy ví sinh viên.'];
            }

            $ins = $this->pdo->prepare(
                "INSERT INTO top_up_request (wallet_id, bill_image_url, amount, bank_transaction_code, status)
                 VALUES (?, ?, ?, ?, 'PENDING')"
            );
            $ins->execute([(int) $wallet['id'], $billImageUrl, $amount, $code]);
            $reqId = (int) $this->pdo->lastInsertId();

            $this->tasks->create('FINANCE', 'TOP_UP', $reqId, 'OPEN');
            $this->pdo->commit();
            return ['ok' => true, 'id' => $reqId];
        } catch (\PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ((string) $e->getCode() === '23000') {
                return ['ok' => false, 'error' => 'Mã giao dịch ngân hàng đã được sử dụng.'];
            }
            throw $e;
        }
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function reviewTopUp(int $requestId, int $managerId, bool $approve, string $rejectReason = ''): array
    {
        $reason = trim($rejectReason);
        if (!$approve && $reason === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập lý do từ chối yêu cầu nạp tiền.'];
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM top_up_request WHERE id = ? FOR UPDATE');
            $stmt->execute([$requestId]);
            $req = $stmt->fetch();
            if ($req === false) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy yêu cầu nạp tiền.'];
            }
            if ($req['status'] !== 'PENDING') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Yêu cầu nạp tiền đã được xử lý trước đó.'];
            }

            $wallet = $this->repo->findWalletByIdForUpdate((int) $req['wallet_id']);
            if ($wallet === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy ví sinh viên.'];
            }
            $studentId = (int) $wallet['student_id'];
            $amount = (float) $req['amount'];

            if ($approve) {
                $this->pdo->prepare('UPDATE wallet SET balance = balance + ? WHERE id = ?')
                    ->execute([$amount, (int) $wallet['id']]);
                $this->pdo->prepare(
                    "INSERT INTO wallet_transaction (wallet_id, top_up_request_id, transaction_type, amount, created_at)
                     VALUES (?, ?, 'TOP_UP', ?, NOW())"
                )->execute([(int) $wallet['id'], $requestId, $amount]);
                $this->pdo->prepare(
                    "UPDATE top_up_request SET status = 'APPROVED', reviewer_id = ?, reviewed_at = NOW(), reject_reason = NULL WHERE id = ?"
                )->execute([$managerId, $requestId]);

                $this->notifications->send(
                    $studentId,
                    'Yêu cầu nạp ví ' . format_vnd($amount) . " (mã {$req['bank_transaction_code']}) đã được duyệt."
                );
            } else {
                $this->pdo->prepare(
                    "UPDATE top_up_request SET status = 'REJECTED', reviewer_id = ?, reviewed_at = NOW(), reject_reason = ? WHERE id = ?"
                )->execute([$managerId, $reason, $requestId]);

                $this->notifications->send(
                    $studentId,
                    'Yêu cầu nạp ví ' . format_vnd($amount) . " bị từ chối. Lý do: {$reason}"
                );
            }

            $this->tasks->markDoneByRef('TOP_UP', $requestId);
            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    // =========================================================================
    // UC-13 & UC-17: WALLET WITHDRAWAL (max 1/day, deduct immediately)
    // =========================================================================

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, error?: string, id?: int}
     */
    public function submitWithdrawal(int $studentId, array $input, ?string $qrImageUrl = null): array
    {
        $amount = (float) ($input['amount'] ?? 0);
        $bankName = trim((string) ($input['bank_name'] ?? ''));
        $accountNumber = trim((string) ($input['account_number'] ?? ''));
        $accountHolder = trim((string) ($input['account_holder'] ?? ''));

        if ($amount <= 0) {
            return ['ok' => false, 'error' => 'Số tiền rút phải lớn hơn 0.'];
        }
        if ($bankName === '' || $accountNumber === '' || $accountHolder === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập đầy đủ ngân hàng, số tài khoản và chủ tài khoản.'];
        }

        $this->pdo->beginTransaction();
        try {
            $wallet = $this->repo->findWalletByStudentForUpdate($studentId);
            if ($wallet === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy ví sinh viên.'];
            }
            $walletId = (int) $wallet['id'];

            // Max 1 withdrawal per calendar day
            $cStmt = $this->pdo->prepare(
                'SELECT COUNT(*) FROM withdrawal_request WHERE wallet_id = ? AND DATE(created_at) = CURDATE()'
            );
            $cStmt->execute([$walletId]);
            if ((int) $cStmt->fetchColumn() >= 1) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Mỗi ngày chỉ được gửi tối đa 1 yêu cầu rút tiền.'];
            }

            if ((float) $wallet['balance'] < $amount) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Ví không đủ số dư để thực hiện yêu cầu rút tiền.'];
            }

            // Create request & deduct immediately
            $ins = $this->pdo->prepare(
                "INSERT INTO withdrawal_request (wallet_id, bank_name, account_number, account_holder, qr_image_url, amount, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, 'PENDING', NOW())"
            );
            $ins->execute([$walletId, $bankName, $accountNumber, $accountHolder, $qrImageUrl, $amount]);
            $reqId = (int) $this->pdo->lastInsertId();

            $this->pdo->prepare('UPDATE wallet SET balance = balance - ? WHERE id = ?')
                ->execute([$amount, $walletId]);
            $this->pdo->prepare(
                "INSERT INTO wallet_transaction (wallet_id, withdrawal_request_id, transaction_type, amount, created_at)
                 VALUES (?, ?, 'WITHDRAW', ?, NOW())"
            )->execute([$walletId, $reqId, $amount]);

            $this->tasks->create('FINANCE', 'WITHDRAWAL', $reqId, 'OPEN');
            $this->pdo->commit();
            return ['ok' => true, 'id' => $reqId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function reviewWithdrawal(
        int $requestId,
        int $managerId,
        bool $approve,
        ?string $proofImageUrl = null,
        string $rejectReason = ''
    ): array {
        $reason = trim($rejectReason);
        if (!$approve && $reason === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập lý do từ chối yêu cầu rút tiền.'];
        }
        if ($approve && ($proofImageUrl === null || $proofImageUrl === '')) {
            return ['ok' => false, 'error' => 'Vui lòng tải ảnh minh chứng chuyển tiền khi duyệt rút ví.'];
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM withdrawal_request WHERE id = ? FOR UPDATE');
            $stmt->execute([$requestId]);
            $req = $stmt->fetch();
            if ($req === false) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy yêu cầu rút tiền.'];
            }
            if ($req['status'] !== 'PENDING') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Yêu cầu rút tiền đã được xử lý trước đó.'];
            }

            $wallet = $this->repo->findWalletByIdForUpdate((int) $req['wallet_id']);
            if ($wallet === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy ví sinh viên.'];
            }
            $studentId = (int) $wallet['student_id'];
            $amount = (float) $req['amount'];

            if ($approve) {
                // Already deducted on submission -> DO NOT deduct twice
                $this->pdo->prepare(
                    "UPDATE withdrawal_request SET status = 'APPROVED', reviewer_id = ?, proof_image_url = ?, reviewed_at = NOW(), reject_reason = NULL WHERE id = ?"
                )->execute([$managerId, $proofImageUrl, $requestId]);
                $this->notifications->send(
                    $studentId,
                    'Yêu cầu rút tiền ' . format_vnd($amount) . ' đã được duyệt và chuyển khoản.'
                );
            } else {
                // Refund immediately
                $this->pdo->prepare('UPDATE wallet SET balance = balance + ? WHERE id = ?')
                    ->execute([$amount, (int) $wallet['id']]);
                $this->pdo->prepare(
                    "INSERT INTO wallet_transaction (wallet_id, withdrawal_request_id, transaction_type, amount, created_at)
                     VALUES (?, ?, 'WITHDRAW_REFUND', ?, NOW())"
                )->execute([(int) $wallet['id'], $requestId, $amount]);
                $this->pdo->prepare(
                    "UPDATE withdrawal_request SET status = 'REJECTED', reviewer_id = ?, reviewed_at = NOW(), reject_reason = ? WHERE id = ?"
                )->execute([$managerId, $reason, $requestId]);
                $this->notifications->send(
                    $studentId,
                    'Yêu cầu rút tiền ' . format_vnd($amount) . " bị từ chối và đã hoàn vào ví. Lý do: {$reason}"
                );
            }

            $this->tasks->markDoneByRef('WITHDRAWAL', $requestId);
            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    // =========================================================================
    // APPEND-ONLY REVERSAL HELPER (DL-08)
    // =========================================================================

    /**
     * Reverse a wallet_transaction by inserting a compensating REVERSAL_DEBIT/REVERSAL_CREDIT row.
     */
    public function reverseWalletTransaction(int $originalTxId): int
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM wallet_transaction WHERE id = ? FOR UPDATE');
            $stmt->execute([$originalTxId]);
            $orig = $stmt->fetch();
            if ($orig === false) {
                throw new RuntimeException('Không tìm thấy giao dịch gốc.');
            }
            if (in_array($orig['transaction_type'], ['REVERSAL_CREDIT', 'REVERSAL_DEBIT'], true)) {
                throw new RuntimeException('Không thể đảo ngược một giao dịch đảo ngược.');
            }

            $creditTypes = ['TOP_UP', 'WITHDRAW_REFUND', 'INVOICE_REFUND', 'ORDER_PAYOUT', 'ORDER_REFUND', 'FUND_TRANSFER'];
            $isOrigCredit = in_array($orig['transaction_type'], $creditTypes, true);
            $reversalType = $isOrigCredit ? 'REVERSAL_DEBIT' : 'REVERSAL_CREDIT';
            $amount = (float) $orig['amount'];

            $wallet = $this->repo->findWalletByIdForUpdate((int) $orig['wallet_id']);
            if ($wallet === null) {
                throw new RuntimeException('Không tìm thấy ví.');
            }

            if ($reversalType === 'REVERSAL_DEBIT') {
                if ((float) $wallet['balance'] < $amount) {
                    throw new RuntimeException('Ví không đủ số dư để đảo ngược giao dịch cộng.');
                }
                $this->pdo->prepare('UPDATE wallet SET balance = balance - ? WHERE id = ?')
                    ->execute([$amount, (int) $wallet['id']]);
            } else {
                $this->pdo->prepare('UPDATE wallet SET balance = balance + ? WHERE id = ?')
                    ->execute([$amount, (int) $wallet['id']]);
            }

            $ins = $this->pdo->prepare(
                'INSERT INTO wallet_transaction (wallet_id, reversal_of_id, transaction_type, amount, created_at)
                 VALUES (?, ?, ?, ?, NOW())'
            );
            $ins->execute([(int) $wallet['id'], $originalTxId, $reversalType, $amount]);
            $newId = (int) $this->pdo->lastInsertId();

            $this->pdo->commit();
            return $newId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    // =========================================================================
    // UC-14: INVOICES (create, pay from wallet -> fund INCOME, cancel -> refund + fund EXPENSE)
    // =========================================================================

    public function createInvoice(
        int $studentId,
        string $invoiceType,
        float $amount,
        string $dueDate,
        ?int $dormRoomId = null
    ): int {
        $stmt = $this->pdo->prepare(
            "INSERT INTO invoice (student_id, dorm_room_id, invoice_type, amount, status, due_date)
             VALUES (?, ?, ?, ?, 'UNPAID', ?)"
        );
        $stmt->execute([
            $studentId,
            $invoiceType === 'UTILITY' ? $dormRoomId : null,
            $invoiceType,
            $amount,
            $dueDate,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Pay an UNPAID invoice from student's wallet. Must work standalone OR inside an outer transaction.
     *
     * @return array{ok: bool, error?: string, invoice?: array<string, mixed>}
     */
    public function payInvoice(int $invoiceId, int $studentId): array
    {
        $ownTx = !$this->pdo->inTransaction();
        if ($ownTx) {
            $this->pdo->beginTransaction();
        }
        try {
            $iStmt = $this->pdo->prepare('SELECT * FROM invoice WHERE id = ? FOR UPDATE');
            $iStmt->execute([$invoiceId]);
            $inv = $iStmt->fetch();
            if ($inv === false) {
                if ($ownTx) $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy hóa đơn.'];
            }
            if ((int) $inv['student_id'] !== $studentId) {
                if ($ownTx) $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Bạn không có quyền thanh toán hóa đơn này.'];
            }
            if ($inv['status'] !== 'UNPAID') {
                if ($ownTx) $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Hóa đơn không ở trạng thái chờ thanh toán.'];
            }

            $amount = (float) $inv['amount'];
            $wallet = $this->repo->findWalletByStudentForUpdate($studentId);
            if ($wallet === null || (float) $wallet['balance'] < $amount) {
                if ($ownTx) $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Ví không đủ số dư để thanh toán hóa đơn.'];
            }

            $fund = $this->repo->findFundForUpdate(self::FUND_ID);
            if ($fund === null) {
                if ($ownTx) $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy quỹ trường.'];
            }

            // Deduct student wallet
            $this->pdo->prepare('UPDATE wallet SET balance = balance - ? WHERE id = ?')
                ->execute([$amount, (int) $wallet['id']]);
            $this->pdo->prepare(
                "INSERT INTO wallet_transaction (wallet_id, invoice_id, transaction_type, amount, created_at)
                 VALUES (?, ?, 'INVOICE_PAYMENT', ?, NOW())"
            )->execute([(int) $wallet['id'], $invoiceId, $amount]);

            // Update invoice status
            $this->pdo->prepare("UPDATE invoice SET status = 'PAID' WHERE id = ?")->execute([$invoiceId]);

            // Record fund INCOME
            $this->pdo->prepare('UPDATE fund SET balance = balance + ? WHERE id = ?')
                ->execute([$amount, (int) $fund['id']]);
            $this->pdo->prepare(
                "INSERT INTO fund_transaction (fund_id, invoice_id, transaction_type, amount, created_at)
                 VALUES (?, ?, 'INCOME', ?, NOW())"
            )->execute([(int) $fund['id'], $invoiceId, $amount]);

            // Post-payment hooks for integrated modules
            $this->afterInvoicePaid($inv);

            $inv['status'] = 'PAID';
            $this->notifications->send(
                $studentId,
                'Bạn đã thanh toán hóa đơn ' . Labels::get('invoice_type', (string) $inv['invoice_type']) . ' số tiền ' . format_vnd($amount) . '.'
            );

            if ($ownTx) {
                $this->pdo->commit();
            }
            return ['ok' => true, 'invoice' => $inv];
        } catch (\Throwable $e) {
            if ($ownTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Cancel an invoice. If already PAID, refunds student wallet & records fund EXPENSE.
     */
    public function cancelInvoice(int $invoiceId): void
    {
        $ownTx = !$this->pdo->inTransaction();
        if ($ownTx) {
            $this->pdo->beginTransaction();
        }
        try {
            $iStmt = $this->pdo->prepare('SELECT * FROM invoice WHERE id = ? FOR UPDATE');
            $iStmt->execute([$invoiceId]);
            $inv = $iStmt->fetch();
            if ($inv === false || $inv['status'] === 'CANCELLED') {
                if ($ownTx) $this->pdo->commit();
                return;
            }

            if ($inv['status'] === 'PAID') {
                $amount = (float) $inv['amount'];
                $wallet = $this->repo->findWalletByStudentForUpdate((int) $inv['student_id']);
                $fund = $this->repo->findFundForUpdate(self::FUND_ID);
                if ($wallet !== null) {
                    $this->pdo->prepare('UPDATE wallet SET balance = balance + ? WHERE id = ?')
                        ->execute([$amount, (int) $wallet['id']]);
                    $this->pdo->prepare(
                        "INSERT INTO wallet_transaction (wallet_id, invoice_id, transaction_type, amount, created_at)
                         VALUES (?, ?, 'INVOICE_REFUND', ?, NOW())"
                    )->execute([(int) $wallet['id'], $invoiceId, $amount]);
                }
                if ($fund !== null && (float) $fund['balance'] >= $amount) {
                    $this->pdo->prepare('UPDATE fund SET balance = balance - ? WHERE id = ?')
                        ->execute([$amount, (int) $fund['id']]);
                    $this->pdo->prepare(
                        "INSERT INTO fund_transaction (fund_id, invoice_id, transaction_type, amount, created_at)
                         VALUES (?, ?, 'EXPENSE', ?, NOW())"
                    )->execute([(int) $fund['id'], $invoiceId, $amount]);
                }
                $this->notifications->send(
                    (int) $inv['student_id'],
                    'Hóa đơn #' . $invoiceId . ' đã bị hủy và hoàn ' . format_vnd($amount) . ' vào ví.'
                );
            }

            $this->pdo->prepare("UPDATE invoice SET status = 'CANCELLED' WHERE id = ?")->execute([$invoiceId]);

            if ($ownTx) {
                $this->pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($ownTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Module side-effects when an invoice transitions to PAID.
     *
     * @param array<string, mixed> $inv
     */
    private function afterInvoicePaid(array $inv): void
    {
        $invoiceId = (int) $inv['id'];
        $type = (string) $inv['invoice_type'];

        if ($type === 'PROCEDURE_FEE') {
            $prStmt = $this->pdo->prepare('SELECT id, status FROM procedure_request WHERE invoice_id = ? LIMIT 1');
            $prStmt->execute([$invoiceId]);
            $pr = $prStmt->fetch();
            if ($pr !== false && $pr['status'] === 'PENDING') {
                // Only now enter PROCEDURE shared task queue!
                $exists = $this->pdo->prepare("SELECT 1 FROM task WHERE task_type = 'PROCEDURE_REQUEST' AND reference_id = ? LIMIT 1");
                $exists->execute([(int) $pr['id']]);
                if ($exists->fetchColumn() === false) {
                    $this->tasks->create('PROCEDURE', 'PROCEDURE_REQUEST', (int) $pr['id'], 'OPEN');
                }
            }
        } elseif ($type === 'DORM_ROOM') {
            $rrStmt = $this->pdo->prepare("SELECT id FROM residence_registration WHERE invoice_id = ? AND status = 'AWAITING_PAYMENT' LIMIT 1");
            $rrStmt->execute([$invoiceId]);
            $rrId = $rrStmt->fetchColumn();
            if ($rrId !== false) {
                $this->pdo->prepare("UPDATE residence_registration SET status = 'APPROVED' WHERE id = ?")->execute([(int) $rrId]);
            }

            $rcStmt = $this->pdo->prepare("SELECT id, residence_id, new_end_date FROM residence_change_request WHERE invoice_id = ? AND status = 'AWAITING_PAYMENT' AND change_type = 'EXTEND' LIMIT 1");
            $rcStmt->execute([$invoiceId]);
            $rc = $rcStmt->fetch();
            if ($rc !== false) {
                $this->pdo->prepare("UPDATE residence_change_request SET status = 'APPROVED' WHERE id = ?")->execute([(int) $rc['id']]);
                if (!empty($rc['new_end_date'])) {
                    $this->pdo->prepare('UPDATE residence SET end_date = ? WHERE id = ?')
                        ->execute([$rc['new_end_date'], (int) $rc['residence_id']]);
                }
            }
        } elseif ($type === 'UTILITY' && !empty($inv['dorm_room_id'])) {
            $roomId = (int) $inv['dorm_room_id'];
            // Check if any OTHER overdue unpaid utility invoice remains for this room
            $still = $this->pdo->prepare(
                "SELECT 1 FROM invoice WHERE dorm_room_id = ? AND invoice_type = 'UTILITY' AND status = 'UNPAID' AND due_date < CURDATE() LIMIT 1"
            );
            $still->execute([$roomId]);
            if ($still->fetchColumn() === false) {
                $this->pdo->prepare('UPDATE dorm_room SET is_utilities_cut = 0 WHERE id = ?')->execute([$roomId]);
            }
        }
    }

    // =========================================================================
    // UC-18, UC-19, UC-20, UC-21: FUND & ESCROW TRANSFER
    // =========================================================================

    /**
     * UC-20: Finance manager submits a DEPOSIT or WITHDRAW request (must be approved by another Finance manager).
     *
     * @return array{ok: bool, error?: string, id?: int}
     */
    public function createFundRequest(
        int $creatorId,
        string $requestType,
        float $amount,
        ?string $evidenceImageUrl = null
    ): array {
        if (!in_array($requestType, ['DEPOSIT', 'WITHDRAW'], true)) {
            return ['ok' => false, 'error' => 'Loại yêu cầu quỹ không hợp lệ.'];
        }
        if ($amount <= 0) {
            return ['ok' => false, 'error' => 'Số tiền phải lớn hơn 0.'];
        }

        $this->pdo->beginTransaction();
        try {
            $ins = $this->pdo->prepare(
                "INSERT INTO fund_request (fund_id, creator_id, request_type, amount, evidence_image_url, status)
                 VALUES (?, ?, ?, ?, ?, 'PENDING')"
            );
            $ins->execute([self::FUND_ID, $creatorId, $requestType, $amount, $evidenceImageUrl]);
            $reqId = (int) $this->pdo->lastInsertId();

            $this->tasks->create('FINANCE', 'FUND_REQUEST', $reqId, 'OPEN');
            $this->pdo->commit();
            return ['ok' => true, 'id' => $reqId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * UC-21: Another Finance manager approves/rejects a DEPOSIT or WITHDRAW request (4-eyes principle!).
     *
     * @return array{ok: bool, error?: string}
     */
    public function reviewFundRequest(int $requestId, int $reviewerId, bool $approve, string $rejectReason = ''): array
    {
        $reason = trim($rejectReason);
        if (!$approve && $reason === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập lý do từ chối.'];
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM fund_request WHERE id = ? FOR UPDATE');
            $stmt->execute([$requestId]);
            $req = $stmt->fetch();
            if ($req === false) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy yêu cầu quỹ.'];
            }
            if ((int) $req['creator_id'] === $reviewerId) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Người duyệt yêu cầu quỹ phải khác người tạo yêu cầu.'];
            }
            if ($req['status'] !== 'PENDING' || !in_array($req['request_type'], ['DEPOSIT', 'WITHDRAW'], true)) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Yêu cầu quỹ không thể xử lý.'];
            }

            $fund = $this->repo->findFundForUpdate((int) $req['fund_id']);
            if ($fund === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy quỹ trường.'];
            }
            $amount = (float) $req['amount'];

            if ($approve) {
                if ($req['request_type'] === 'DEPOSIT') {
                    $this->pdo->prepare('UPDATE fund SET balance = balance + ? WHERE id = ?')
                        ->execute([$amount, (int) $fund['id']]);
                    $txType = 'INCOME';
                } else {
                    if ((float) $fund['balance'] < $amount) {
                        $this->pdo->rollBack();
                        return ['ok' => false, 'error' => 'Số dư quỹ không đủ để rút.'];
                    }
                    $this->pdo->prepare('UPDATE fund SET balance = balance - ? WHERE id = ?')
                        ->execute([$amount, (int) $fund['id']]);
                    $txType = 'EXPENSE';
                }

                $this->pdo->prepare(
                    'INSERT INTO fund_transaction (fund_id, fund_request_id, transaction_type, amount, created_at)
                     VALUES (?, ?, ?, ?, NOW())'
                )->execute([(int) $fund['id'], $requestId, $txType, $amount]);

                $this->pdo->prepare(
                    "UPDATE fund_request SET status = 'APPROVED', reviewer_id = ?, reviewed_at = NOW(), reject_reason = NULL WHERE id = ?"
                )->execute([$reviewerId, $requestId]);

                $this->notifications->send(
                    (int) $req['creator_id'],
                    'Yêu cầu ' . Labels::get('fund_request_type', (string) $req['request_type']) . ' ' . format_vnd($amount) . ' đã được duyệt.'
                );
            } else {
                $this->pdo->prepare(
                    "UPDATE fund_request SET status = 'REJECTED', reviewer_id = ?, reviewed_at = NOW(), reject_reason = ? WHERE id = ?"
                )->execute([$reviewerId, $reason, $requestId]);
                $this->notifications->send(
                    (int) $req['creator_id'],
                    'Yêu cầu ' . Labels::get('fund_request_type', (string) $req['request_type']) . ' ' . format_vnd($amount) . " bị từ chối. Lý do: {$reason}"
                );
            }

            $this->tasks->markDoneByRef('FUND_REQUEST', $requestId);
            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * UC-18: Finance manager transfers money from fund to student via escrow_hold.
     *
     * @return array{ok: bool, error?: string, id?: int}
     */
    public function transferFundToStudent(int $creatorId, int $studentId, float $amount): array
    {
        if ($amount <= 0) {
            return ['ok' => false, 'error' => 'Số tiền chuyển phải lớn hơn 0.'];
        }

        $this->pdo->beginTransaction();
        try {
            $wallet = $this->repo->findWalletByStudent($studentId);
            if ($wallet === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy ví của sinh viên nhận tiền.'];
            }

            $fund = $this->repo->findFundForUpdate(self::FUND_ID);
            if ($fund === null || (float) $fund['balance'] < $amount) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Số dư quỹ không đủ để chuyển tiền.'];
            }

            $this->pdo->prepare('UPDATE fund SET balance = balance - ? WHERE id = ?')
                ->execute([$amount, (int) $fund['id']]);

            $insReq = $this->pdo->prepare(
                "INSERT INTO fund_request (fund_id, creator_id, recipient_id, request_type, amount, status, reviewed_at)
                 VALUES (?, ?, ?, 'TRANSFER', ?, 'APPROVED', NOW())"
            );
            $insReq->execute([(int) $fund['id'], $creatorId, $studentId, $amount]);
            $reqId = (int) $this->pdo->lastInsertId();

            $this->pdo->prepare(
                "INSERT INTO fund_transaction (fund_id, fund_request_id, transaction_type, amount, created_at)
                 VALUES (?, ?, 'EXPENSE', ?, NOW())"
            )->execute([(int) $fund['id'], $reqId, $amount]);

            $this->pdo->prepare(
                "INSERT INTO escrow_hold (fund_request_id, amount, status, created_at)
                 VALUES (?, ?, 'HELD', NOW())"
            )->execute([$reqId, $amount]);

            $this->notifications->send(
                $studentId,
                'Bạn có khoản tiền chuyển từ quỹ trường ' . format_vnd($amount) . '. Vui lòng xác nhận trong mục Ví (tự động cộng sau 7 ngày).'
            );

            $this->pdo->commit();
            return ['ok' => true, 'id' => $reqId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * UC-15: Student confirms receipt of fund transfer (or auto-called after 7 days).
     *
     * @return array{ok: bool, error?: string}
     */
    public function releaseFundTransferEscrow(int $fundRequestId, ?int $expectedStudentId = null, bool $isAuto = false): array
    {
        $ownTx = !$this->pdo->inTransaction();
        if ($ownTx) {
            $this->pdo->beginTransaction();
        }
        try {
            $frStmt = $this->pdo->prepare('SELECT * FROM fund_request WHERE id = ? FOR UPDATE');
            $frStmt->execute([$fundRequestId]);
            $fr = $frStmt->fetch();
            if ($fr === false || $fr['request_type'] !== 'TRANSFER') {
                if ($ownTx) $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy khoản chuyển tiền.'];
            }
            if ($expectedStudentId !== null && (int) $fr['recipient_id'] !== $expectedStudentId) {
                if ($ownTx) $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Bạn không có quyền xác nhận khoản tiền này.'];
            }
            if ($fr['status'] === 'CONFIRMED') {
                if ($ownTx) $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Khoản tiền này đã được xác nhận trước đó.'];
            }

            $ehStmt = $this->pdo->prepare('SELECT * FROM escrow_hold WHERE fund_request_id = ? FOR UPDATE');
            $ehStmt->execute([$fundRequestId]);
            $eh = $ehStmt->fetch();
            if ($eh === false || $eh['status'] !== 'HELD') {
                if ($ownTx) $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Khoản tiền giữ trung gian không còn hiệu lực.'];
            }

            $studentId = (int) $fr['recipient_id'];
            $amount = (float) $eh['amount'];
            $wallet = $this->repo->findWalletByStudentForUpdate($studentId);
            if ($wallet === null) {
                if ($ownTx) $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy ví sinh viên.'];
            }

            $this->pdo->prepare('UPDATE wallet SET balance = balance + ? WHERE id = ?')
                ->execute([$amount, (int) $wallet['id']]);
            $this->pdo->prepare(
                "INSERT INTO wallet_transaction (wallet_id, escrow_hold_id, transaction_type, amount, created_at)
                 VALUES (?, ?, 'FUND_TRANSFER', ?, NOW())"
            )->execute([(int) $wallet['id'], (int) $eh['id'], $amount]);

            $this->pdo->prepare("UPDATE escrow_hold SET status = 'RELEASED', released_at = NOW() WHERE id = ?")
                ->execute([(int) $eh['id']]);
            $this->pdo->prepare("UPDATE fund_request SET status = 'CONFIRMED', confirmed_at = NOW() WHERE id = ?")
                ->execute([$fundRequestId]);

            $msg = $isAuto
                ? 'Khoản chuyển từ quỹ ' . format_vnd($amount) . ' đã tự động cộng vào ví sau 7 ngày.'
                : 'Bạn đã xác nhận nhận ' . format_vnd($amount) . ' từ quỹ trường vào ví.';
            $this->notifications->send($studentId, $msg);

            if ($ownTx) {
                $this->pdo->commit();
            }
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($ownTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
