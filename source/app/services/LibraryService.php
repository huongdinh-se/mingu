<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\FinanceRepository;
use App\Repositories\LibraryRepository;
use App\Repositories\TaskRepository;
use PDO;

final class LibraryService
{
    public const CATEGORIES = [
        'IT', 'AI', 'COMPUTER_ENGINEERING', 'ART_DESIGN', 'DIGITAL_ECONOMY',
        'FOREIGN_LANGUAGE', 'BASIC_SCIENCE', 'SOFT_SKILL', 'STARTUP',
        'PSYCHOLOGY', 'LITERATURE', 'LAW', 'REFERENCE', 'OTHER',
    ];
    public const LANGUAGES = ['VI', 'EN', 'JA', 'ZH', 'KO', 'FR', 'DE', 'RU', 'ES', 'IT', 'TH', 'OTHER'];

    private PDO $pdo;
    private LibraryRepository $repo;
    private FinanceRepository $financeRepo;
    private FinanceService $finance;
    private TaskRepository $tasks;
    private NotificationService $notifications;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->repo = new LibraryRepository($this->pdo);
        $this->financeRepo = new FinanceRepository($this->pdo);
        $this->finance = new FinanceService($this->pdo);
        $this->tasks = new TaskRepository($this->pdo);
        $this->notifications = new NotificationService($this->pdo);
    }

    /**
     * UC-34: Library manager adds a print or electronic material.
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, error?: string, id?: int}
     */
    public function createMaterial(array $input, ?string $coverUrl = null, ?string $fileUrl = null): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        $type = (string) ($input['material_type'] ?? 'print');
        $category = (string) ($input['category'] ?? 'OTHER');
        $language = (string) ($input['language'] ?? 'VI');
        $desc = trim((string) ($input['description'] ?? ''));
        $author = trim((string) ($input['author'] ?? ''));
        $publisher = trim((string) ($input['publisher'] ?? ''));
        $year = !empty($input['publication_year']) ? (int) $input['publication_year'] : null;
        $isbn = trim((string) ($input['isbn'] ?? ''));

        if ($title === '' || $desc === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập tên và mô tả tài liệu.'];
        }
        if (!in_array($category, self::CATEGORIES, true) || !in_array($language, self::LANGUAGES, true)) {
            return ['ok' => false, 'error' => 'Thể loại hoặc ngôn ngữ không hợp lệ.'];
        }
        if ($type === 'electronic' && ($fileUrl === null || $fileUrl === '')) {
            return ['ok' => false, 'error' => 'Tài liệu điện tử bắt buộc có tệp đính kèm.'];
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                "INSERT INTO library_material (title, cover_image_url, author, publisher, publication_year, isbn, category, language, description, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'AVAILABLE')"
            )->execute([
                $title, $coverUrl, $author !== '' ? $author : null,
                $publisher !== '' ? $publisher : null, $year,
                $isbn !== '' ? $isbn : null, $category, $language, $desc,
            ]);
            $matId = (int) $this->pdo->lastInsertId();

            if ($type === 'electronic') {
                $accessType = in_array(($input['access_type'] ?? 'FREE'), ['FREE', 'RESTRICTED'], true) ? (string) $input['access_type'] : 'FREE';
                $this->pdo->prepare(
                    'INSERT INTO electronic_material (id, file_url, access_type) VALUES (?, ?, ?)'
                )->execute([$matId, $fileUrl, $accessType]);
            } else {
                $shelf = trim((string) ($input['shelf_location'] ?? ''));
                $copies = max(0, (int) ($input['available_copies'] ?? 1));
                $cond = in_array(($input['condition'] ?? 'GOOD'), ['GOOD', 'DAMAGED', 'LOST'], true) ? (string) $input['condition'] : 'GOOD';
                $this->pdo->prepare(
                    'INSERT INTO print_material (id, shelf_location, available_copies, `condition`) VALUES (?, ?, ?, ?)'
                )->execute([$matId, $shelf !== '' ? $shelf : null, $copies, $cond]);
            }

            $this->pdo->commit();
            return ['ok' => true, 'id' => $matId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * UC-40: Student reviews a library material (1-5 stars, unique per student/material).
     *
     * @return array{ok: bool, error?: string}
     */
    public function submitReview(int $materialId, int $studentId, int $rating, string $content): array
    {
        $clean = trim($content);
        if ($rating < 1 || $rating > 5) {
            return ['ok' => false, 'error' => 'Số sao phải từ 1 đến 5.'];
        }
        if ($clean === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập nội dung đánh giá.'];
        }
        try {
            $this->pdo->prepare(
                'INSERT INTO material_review (material_id, student_id, rating, content) VALUES (?, ?, ?, ?)'
            )->execute([$materialId, $studentId, $rating, $clean]);
            return ['ok' => true];
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                return ['ok' => false, 'error' => 'Bạn đã đánh giá tài liệu này rồi.'];
            }
            throw $e;
        }
    }

    /**
     * UC-41: Student contributes a material (enters LIBRARY task queue).
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, error?: string, id?: int}
     */
    public function contribute(int $studentId, array $input, string $fileUrl, ?string $coverUrl = null): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        $desc = trim((string) ($input['description'] ?? ''));
        $category = (string) ($input['category'] ?? 'OTHER');
        $language = (string) ($input['language'] ?? 'VI');

        if ($title === '' || $desc === '' || $fileUrl === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập tiêu đề, mô tả và tải tệp tài liệu.'];
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                "INSERT INTO material_contribution (student_id, title, cover_image_url, file_url, author, publisher, publication_year, isbn, category, language, description, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING')"
            )->execute([
                $studentId, $title, $coverUrl, $fileUrl,
                trim((string) ($input['author'] ?? '')) ?: null,
                trim((string) ($input['publisher'] ?? '')) ?: null,
                !empty($input['publication_year']) ? (int) $input['publication_year'] : null,
                trim((string) ($input['isbn'] ?? '')) ?: null,
                in_array($category, self::CATEGORIES, true) ? $category : 'OTHER',
                in_array($language, self::LANGUAGES, true) ? $language : 'VI',
                $desc,
            ]);
            $id = (int) $this->pdo->lastInsertId();
            $this->tasks->create('LIBRARY', 'CONTRIBUTION', $id, 'OPEN');
            $this->pdo->commit();
            return ['ok' => true, 'id' => $id];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * UC-35: Approve or reject student contribution. Approved publishes as electronic_material (FREE).
     *
     * @return array{ok: bool, error?: string}
     */
    public function reviewContribution(int $contribId, int $managerId, bool $approve): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM material_contribution WHERE id = ? FOR UPDATE');
            $stmt->execute([$contribId]);
            $mc = $stmt->fetch();
            if ($mc === false || $mc['status'] !== 'PENDING') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Đóng góp không tồn tại hoặc đã xử lý.'];
            }

            if ($approve) {
                $this->pdo->prepare(
                    "INSERT INTO library_material (title, cover_image_url, author, publisher, publication_year, isbn, category, language, description, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'AVAILABLE')"
                )->execute([
                    $mc['title'], $mc['cover_image_url'], $mc['author'], $mc['publisher'],
                    $mc['publication_year'], $mc['isbn'], $mc['category'], $mc['language'], $mc['description'],
                ]);
                $matId = (int) $this->pdo->lastInsertId();
                $this->pdo->prepare(
                    "INSERT INTO electronic_material (id, file_url, access_type) VALUES (?, ?, 'FREE')"
                )->execute([$matId, $mc['file_url']]);
                $this->pdo->prepare("UPDATE material_contribution SET status = 'APPROVED', reviewer_id = ? WHERE id = ?")
                    ->execute([$managerId, $contribId]);
                $this->notifications->send((int) $mc['student_id'], "Tài liệu đóng góp \"{$mc['title']}\" đã được duyệt và đăng lên thư viện.");
            } else {
                $this->pdo->prepare("UPDATE material_contribution SET status = 'REJECTED', reviewer_id = ? WHERE id = ?")
                    ->execute([$managerId, $contribId]);
                $this->notifications->send((int) $mc['student_id'], "Tài liệu đóng góp \"{$mc['title']}\" đã bị từ chối.");
            }

            $this->tasks->markDoneByRef('CONTRIBUTION', $contribId);
            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * UC-42: Create multi-book print borrow slip (blocked by unpaid LIBRARY_FINE, decrements copies immediately).
     *
     * @param int[] $materialIds
     * @return array{ok: bool, error?: string, id?: int}
     */
    public function createBorrowSlip(int $studentId, array $materialIds, string $dueDate): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $materialIds), static fn(int $x): bool => $x > 0)));
        if (empty($ids)) {
            return ['ok' => false, 'error' => 'Vui lòng chọn ít nhất 1 cuốn sách in để mượn.'];
        }
        if (strtotime($dueDate) === false || strtotime($dueDate) < strtotime(date('Y-m-d'))) {
            return ['ok' => false, 'error' => 'Hạn trả không hợp lệ.'];
        }

        // Block if student has any UNPAID LIBRARY_FINE invoice (CN-27)
        if ($this->financeRepo->hasUnpaidInvoice($studentId, 'LIBRARY_FINE')) {
            return ['ok' => false, 'error' => 'Bạn đang có hóa đơn phạt thư viện chưa thanh toán. Vui lòng thanh toán trước khi mượn thêm sách.'];
        }

        $this->pdo->beginTransaction();
        try {
            // Lock and verify every chosen book
            foreach ($ids as $mid) {
                $stmt = $this->pdo->prepare(
                    'SELECT pm.available_copies, m.status, m.title
                     FROM print_material pm
                     INNER JOIN library_material m ON m.id = pm.id
                     WHERE pm.id = ? FOR UPDATE'
                );
                $stmt->execute([$mid]);
                $book = $stmt->fetch();
                if ($book === false || $book['status'] !== 'AVAILABLE') {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Một trong các sách đã chọn không khả dụng.'];
                }
                if ((int) $book['available_copies'] < 1) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => "Sách \"{$book['title']}\" hiện không đủ bản còn lại."];
                }
            }

            $this->pdo->prepare(
                "INSERT INTO borrow_slip (student_id, due_date, status, created_at) VALUES (?, ?, 'PENDING', NOW())"
            )->execute([$studentId, $dueDate]);
            $slipId = (int) $this->pdo->lastInsertId();

            foreach ($ids as $mid) {
                $this->pdo->prepare('INSERT INTO borrow_slip_item (borrow_slip_id, print_material_id) VALUES (?, ?)')
                    ->execute([$slipId, $mid]);
                $this->pdo->prepare('UPDATE print_material SET available_copies = available_copies - 1 WHERE id = ?')
                    ->execute([$mid]);
            }

            $this->tasks->create('LIBRARY', 'BORROW_SLIP', $slipId, 'OPEN');
            $this->pdo->commit();
            return ['ok' => true, 'id' => $slipId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * UC-36: Library manager approves/rejects borrow slip (reject restores copies).
     *
     * @return array{ok: bool, error?: string}
     */
    public function reviewBorrowSlip(int $slipId, int $managerId, bool $approve): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM borrow_slip WHERE id = ? FOR UPDATE');
            $stmt->execute([$slipId]);
            $slip = $stmt->fetch();
            if ($slip === false || $slip['status'] !== 'PENDING') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Phiếu mượn không ở trạng thái Chờ duyệt.'];
            }

            if ($approve) {
                $this->pdo->prepare("UPDATE borrow_slip SET status = 'BORROWING', approver_id = ? WHERE id = ?")
                    ->execute([$managerId, $slipId]);
                $this->notifications->send((int) $slip['student_id'], "Phiếu mượn sách #{$slipId} đã được duyệt. Hạn trả: " . format_date((string) $slip['due_date']) . '.');
            } else {
                $items = $this->repo->listBorrowSlipItems($slipId);
                foreach ($items as $it) {
                    $this->pdo->prepare('UPDATE print_material SET available_copies = available_copies + 1 WHERE id = ?')
                        ->execute([(int) $it['print_material_id']]);
                }
                $this->pdo->prepare("UPDATE borrow_slip SET status = 'CANCELLED', approver_id = ? WHERE id = ?")
                    ->execute([$managerId, $slipId]);
                $this->notifications->send((int) $slip['student_id'], "Phiếu mượn sách #{$slipId} đã bị từ chối và hủy.");
            }

            $this->tasks->markDoneByRef('BORROW_SLIP', $slipId);
            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Student cancels PENDING borrow slip (restores copies).
     *
     * @return array{ok: bool, error?: string}
     */
    public function cancelBorrowSlipByStudent(int $slipId, int $studentId): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM borrow_slip WHERE id = ? FOR UPDATE');
            $stmt->execute([$slipId]);
            $slip = $stmt->fetch();
            if ($slip === false || (int) $slip['student_id'] !== $studentId || $slip['status'] !== 'PENDING') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Chỉ có thể hủy phiếu mượn khi đang ở trạng thái Chờ duyệt.'];
            }

            $items = $this->repo->listBorrowSlipItems($slipId);
            foreach ($items as $it) {
                $this->pdo->prepare('UPDATE print_material SET available_copies = available_copies + 1 WHERE id = ?')
                    ->execute([(int) $it['print_material_id']]);
            }
            $this->pdo->prepare("UPDATE borrow_slip SET status = 'CANCELLED' WHERE id = ?")->execute([$slipId]);
            $this->tasks->markCancelledByRef('BORROW_SLIP', $slipId);

            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * UC-37: Create return slip with per-book condition & fixed fine invoice if total penalty > 0.
     *
     * @param array<int, array{condition: string, penalty_reason?: string, penalty_amount?: float|int|string}> $itemResults
     * @return array{ok: bool, error?: string, invoice_id?: int|null}
     */
    public function createReturnSlip(int $slipId, int $managerId, array $itemResults): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM borrow_slip WHERE id = ? FOR UPDATE');
            $stmt->execute([$slipId]);
            $slip = $stmt->fetch();
            if ($slip === false || !in_array($slip['status'], ['BORROWING', 'OVERDUE'], true)) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Chỉ lập phiếu trả cho phiếu đang mượn hoặc quá hạn.'];
            }

            $items = $this->repo->listBorrowSlipItems($slipId);
            $totalFine = 0.0;
            $prepared = [];

            foreach ($items as $it) {
                $bsiId = (int) $it['id'];
                $res = $itemResults[$bsiId] ?? ['condition' => 'GOOD', 'penalty_reason' => '', 'penalty_amount' => 0];
                $cond = in_array(($res['condition'] ?? 'GOOD'), ['GOOD', 'DAMAGED', 'LOST'], true) ? (string) $res['condition'] : 'GOOD';
                $pAmount = max(0.0, (float) ($res['penalty_amount'] ?? 0));
                $pReason = trim((string) ($res['penalty_reason'] ?? ''));
                $totalFine += $pAmount;
                $prepared[] = [
                    'borrow_slip_item_id' => $bsiId,
                    'print_material_id'   => (int) $it['print_material_id'],
                    'condition'           => $cond,
                    'penalty_reason'      => $pReason !== '' ? $pReason : null,
                    'penalty_amount'      => $pAmount,
                ];
            }

            $invoiceId = null;
            if ($totalFine > 0) {
                $invoiceId = $this->finance->createInvoice(
                    (int) $slip['student_id'],
                    'LIBRARY_FINE',
                    $totalFine,
                    date('Y-m-d', strtotime('+7 days'))
                );
            }

            $this->pdo->prepare(
                'INSERT INTO return_slip (borrow_slip_id, creator_id, invoice_id, created_at) VALUES (?, ?, ?, NOW())'
            )->execute([$slipId, $managerId, $invoiceId]);
            $retId = (int) $this->pdo->lastInsertId();

            foreach ($prepared as $p) {
                $this->pdo->prepare(
                    'INSERT INTO return_slip_item (return_slip_id, borrow_slip_item_id, `condition`, penalty_reason, penalty_amount)
                     VALUES (?, ?, ?, ?, ?)'
                )->execute([$retId, $p['borrow_slip_item_id'], $p['condition'], $p['penalty_reason'], $p['penalty_amount']]);

                // Update material condition & restore copy (CN-29: DAMAGED/GOOD restored; LOST not restored)
                if ($p['condition'] !== 'LOST') {
                    $this->pdo->prepare(
                        'UPDATE print_material SET available_copies = available_copies + 1, `condition` = ? WHERE id = ?'
                    )->execute([$p['condition'], $p['print_material_id']]);
                } else {
                    $this->pdo->prepare(
                        'UPDATE print_material SET `condition` = ? WHERE id = ?'
                    )->execute(['LOST', $p['print_material_id']]);
                }
            }

            $this->pdo->prepare("UPDATE borrow_slip SET status = 'RETURNED' WHERE id = ?")->execute([$slipId]);

            $msg = "Phiếu mượn #{$slipId} đã được hoàn tất trả sách.";
            if ($invoiceId !== null) {
                $msg .= ' Phát sinh hóa đơn phạt ' . format_vnd($totalFine) . ' — vui lòng thanh toán để có thể mượn sách mới.';
            }
            $this->notifications->send((int) $slip['student_id'], $msg);

            $this->pdo->commit();
            return ['ok' => true, 'invoice_id' => $invoiceId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * UC-43: Student requests access to a RESTRICTED electronic material.
     *
     * @return array{ok: bool, error?: string, id?: int}
     */
    public function requestEbook(int $materialId, int $studentId, string $reason, int $borrowDays): array
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '' || $borrowDays <= 0) {
            return ['ok' => false, 'error' => 'Vui lòng nhập lý do mượn và số ngày mượn hợp lệ.'];
        }
        $mat = $this->repo->findById($materialId);
        if ($mat === null || $mat['material_type'] !== 'electronic' || $mat['status'] !== 'AVAILABLE') {
            return ['ok' => false, 'error' => 'Tài liệu điện tử không khả dụng.'];
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                "INSERT INTO electronic_borrow_request (student_id, electronic_material_id, reason, borrow_days, status, created_at)
                 VALUES (?, ?, ?, ?, 'PENDING', NOW())"
            )->execute([$studentId, $materialId, $cleanReason, $borrowDays]);
            $reqId = (int) $this->pdo->lastInsertId();
            $this->tasks->create('LIBRARY', 'EBOOK_REQUEST', $reqId, 'OPEN');
            $this->pdo->commit();
            return ['ok' => true, 'id' => $reqId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * UC-38: Approve or reject electronic borrow request.
     *
     * @return array{ok: bool, error?: string}
     */
    public function reviewEbookRequest(int $requestId, int $managerId, bool $approve): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT er.*, m.title FROM electronic_borrow_request er
                 INNER JOIN library_material m ON m.id = er.electronic_material_id
                 WHERE er.id = ? FOR UPDATE'
            );
            $stmt->execute([$requestId]);
            $req = $stmt->fetch();
            if ($req === false || $req['status'] !== 'PENDING') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Yêu cầu không ở trạng thái Chờ duyệt (có thể đã hết hạn).'];
            }

            if ($approve) {
                $this->pdo->prepare(
                    "UPDATE electronic_borrow_request SET status = 'BORROWING', reviewer_id = ?, approved_at = NOW() WHERE id = ?"
                )->execute([$managerId, $requestId]);
                $this->notifications->send((int) $req['student_id'], "Yêu cầu mượn tài liệu điện tử \"{$req['title']}\" đã được duyệt ({$req['borrow_days']} ngày).");
            } else {
                $this->pdo->prepare(
                    "UPDATE electronic_borrow_request SET status = 'REJECTED', reviewer_id = ? WHERE id = ?"
                )->execute([$managerId, $requestId]);
                $this->notifications->send((int) $req['student_id'], "Yêu cầu mượn tài liệu điện tử \"{$req['title']}\" bị từ chối.");
            }

            $this->tasks->markDoneByRef('EBOOK_REQUEST', $requestId);
            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }
}
