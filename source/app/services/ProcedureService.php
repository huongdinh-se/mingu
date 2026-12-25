<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\ProcedureRepository;
use App\Repositories\TaskRepository;
use PDO;

final class ProcedureService
{
    private PDO $pdo;
    private ProcedureRepository $repo;
    private FinanceService $finance;
    private TaskRepository $tasks;
    private NotificationService $notifications;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->repo = new ProcedureRepository($this->pdo);
        $this->finance = new FinanceService($this->pdo);
        $this->tasks = new TaskRepository($this->pdo);
        $this->notifications = new NotificationService($this->pdo);
    }

    /**
     * UC-22: Create or update a procedure.
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, error?: string, id?: int}
     */
    public function saveProcedure(?int $id, int $publisherId, array $input, ?string $formFileUrl = null): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $type = trim((string) ($input['procedure_type'] ?? ''));
        $desc = trim((string) ($input['description'] ?? ''));
        $fee = max(0.0, (float) ($input['fee'] ?? 0));
        $deadlineDays = $fee > 0 ? max(1, (int) ($input['fee_payment_deadline'] ?? 3)) : null;
        $status = in_array(($input['status'] ?? 'ACTIVE'), ['ACTIVE', 'STOPPED'], true) ? (string) $input['status'] : 'ACTIVE';

        if ($name === '' || $type === '' || $desc === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập đầy đủ tên, loại và mô tả thủ tục.'];
        }

        if ($id !== null && $id > 0) {
            $existing = $this->repo->findProcedureById($id);
            if ($existing === null) {
                return ['ok' => false, 'error' => 'Không tìm thấy thủ tục.'];
            }
            $fileToSave = $formFileUrl ?? $existing['form_file_url'];
            $this->pdo->prepare(
                'UPDATE `procedure`
                 SET name = ?, procedure_type = ?, description = ?, fee = ?, fee_payment_deadline = ?, form_file_url = ?, status = ?
                 WHERE id = ?'
            )->execute([$name, $type, $desc, $fee, $deadlineDays, $fileToSave, $status, $id]);
            return ['ok' => true, 'id' => $id];
        }

        $this->pdo->prepare(
            'INSERT INTO `procedure` (publisher_id, name, procedure_type, description, fee, fee_payment_deadline, form_file_url, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$publisherId, $name, $type, $desc, $fee, $deadlineDays, $formFileUrl, $status]);

        return ['ok' => true, 'id' => (int) $this->pdo->lastInsertId()];
    }

    /**
     * UC-24: Student submits a procedure request.
     * - Free: enters PROCEDURE task queue immediately.
     * - Paid: creates PROCEDURE_FEE invoice immediately; enters task queue ONLY AFTER invoice is PAID.
     *
     * @return array{ok: bool, error?: string, id?: int, invoice_id?: int|null}
     */
    public function submitRequest(int $procedureId, int $studentId, string $content, ?string $attachmentUrl = null): array
    {
        $cleanContent = trim($content);
        if ($cleanContent === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập nội dung yêu cầu.'];
        }

        $this->pdo->beginTransaction();
        try {
            $proc = $this->repo->findProcedureById($procedureId);
            if ($proc === null || $proc['status'] !== 'ACTIVE') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Thủ tục không tồn tại hoặc đã dừng áp dụng.'];
            }

            $fee = (float) $proc['fee'];
            $invoiceId = null;

            if ($fee > 0) {
                $days = max(1, (int) ($proc['fee_payment_deadline'] ?? 3));
                $dueDate = date('Y-m-d', strtotime("+{$days} days"));
                $invoiceId = $this->finance->createInvoice($studentId, 'PROCEDURE_FEE', $fee, $dueDate);
            }

            $ins = $this->pdo->prepare(
                "INSERT INTO procedure_request (procedure_id, student_id, invoice_id, content, attachment_url, status, created_at)
                 VALUES (?, ?, ?, ?, ?, 'PENDING', NOW())"
            );
            $ins->execute([$procedureId, $studentId, $invoiceId, $cleanContent, $attachmentUrl]);
            $reqId = (int) $this->pdo->lastInsertId();

            if ($fee <= 0) {
                $this->tasks->create('PROCEDURE', 'PROCEDURE_REQUEST', $reqId, 'OPEN');
            }

            $this->pdo->commit();
            return ['ok' => true, 'id' => $reqId, 'invoice_id' => $invoiceId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * UC-25: Student cancels a procedure request (only while PENDING, before PROCESSING).
     *
     * @return array{ok: bool, error?: string}
     */
    public function cancelRequestByStudent(int $requestId, int $studentId): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM procedure_request WHERE id = ? FOR UPDATE');
            $stmt->execute([$requestId]);
            $req = $stmt->fetch();
            if ($req === false || (int) $req['student_id'] !== $studentId) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy yêu cầu thủ tục.'];
            }

            if ($req['status'] !== 'PENDING') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không thể hủy yêu cầu sau khi quản lý đã bắt đầu xử lý.'];
            }

            if (!empty($req['invoice_id'])) {
                $this->finance->cancelInvoice((int) $req['invoice_id']);
            }

            $this->pdo->prepare("UPDATE procedure_request SET status = 'CANCELLED' WHERE id = ?")
                ->execute([$requestId]);
            $this->tasks->markCancelledByRef('PROCEDURE_REQUEST', $requestId);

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
     * UC-26: Procedure manager processes a request (start PROCESSING, COMPLETE, or REJECT with refund).
     *
     * @return array{ok: bool, error?: string}
     */
    public function processRequest(int $requestId, int $managerId, string $action, string $rejectReason = ''): array
    {
        $reason = trim($rejectReason);
        if ($action === 'reject' && $reason === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập lý do từ chối yêu cầu.'];
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT pr.*, p.name AS procedure_name, i.status AS invoice_status
                 FROM procedure_request pr
                 INNER JOIN `procedure` p ON p.id = pr.procedure_id
                 LEFT JOIN invoice i ON i.id = pr.invoice_id
                 WHERE pr.id = ? FOR UPDATE'
            );
            $stmt->execute([$requestId]);
            $req = $stmt->fetch();
            if ($req === false) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy yêu cầu thủ tục.'];
            }

            // Unpaid fee request MUST NOT be processed
            if ($req['invoice_id'] !== null && $req['invoice_status'] !== 'PAID') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Yêu cầu có lệ phí chưa thanh toán, không thể xử lý.'];
            }

            $studentId = (int) $req['student_id'];
            $procName = (string) $req['procedure_name'];

            if ($action === 'start') {
                if ($req['status'] !== 'PENDING') {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Chỉ có thể bắt đầu xử lý yêu cầu ở trạng thái Chờ tiếp nhận.'];
                }
                $this->pdo->prepare(
                    "UPDATE procedure_request SET status = 'PROCESSING', processor_id = ? WHERE id = ?"
                )->execute([$managerId, $requestId]);
                $this->notifications->send($studentId, "Yêu cầu thủ tục \"{$procName}\" (#{$requestId}) đang được xử lý.");
            } elseif ($action === 'complete') {
                if (!in_array($req['status'], ['PENDING', 'PROCESSING'], true)) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Trạng thái hiện tại không thể hoàn thành.'];
                }
                $this->pdo->prepare(
                    "UPDATE procedure_request SET status = 'COMPLETED', processor_id = ? WHERE id = ?"
                )->execute([$managerId, $requestId]);
                $this->tasks->markDoneByRef('PROCEDURE_REQUEST', $requestId);
                $this->notifications->send($studentId, "Yêu cầu thủ tục \"{$procName}\" (#{$requestId}) đã hoàn thành.");
            } elseif ($action === 'reject') {
                if (!in_array($req['status'], ['PENDING', 'PROCESSING'], true)) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Trạng thái hiện tại không thể từ chối.'];
                }
                if (!empty($req['invoice_id'])) {
                    $this->finance->cancelInvoice((int) $req['invoice_id']);
                }
                $this->pdo->prepare(
                    "UPDATE procedure_request SET status = 'REJECTED', processor_id = ?, reject_reason = ? WHERE id = ?"
                )->execute([$managerId, $reason, $requestId]);
                $this->tasks->markDoneByRef('PROCEDURE_REQUEST', $requestId);
                $this->notifications->send($studentId, "Yêu cầu thủ tục \"{$procName}\" (#{$requestId}) bị từ chối. Lý do: {$reason}");
            } else {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Hành động không hợp lệ.'];
            }

            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
