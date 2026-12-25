<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\DormRepository;
use App\Repositories\FinanceRepository;
use App\Repositories\TaskRepository;
use PDO;

final class DormService
{
    public const TERM_MONTHS = 5;

    private PDO $pdo;
    private DormRepository $repo;
    private FinanceRepository $financeRepo;
    private FinanceService $finance;
    private TaskRepository $tasks;
    private NotificationService $notifications;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->repo = new DormRepository($this->pdo);
        $this->financeRepo = new FinanceRepository($this->pdo);
        $this->finance = new FinanceService($this->pdo);
        $this->tasks = new TaskRepository($this->pdo);
        $this->notifications = new NotificationService($this->pdo);
    }

    // =========================================================================
    // UC-44: STRUCTURE & PRICES
    // =========================================================================

    /** @return array{ok: bool, error?: string} */
    public function createArea(string $name): array
    {
        $clean = trim($name);
        if ($clean === '') return ['ok' => false, 'error' => 'Tên khu không được để trống.'];
        $this->pdo->prepare("INSERT INTO dorm_area (name, status) VALUES (?, 'ACTIVE')")->execute([$clean]);
        return ['ok' => true];
    }

    /** @return array{ok: bool, error?: string} */
    public function createBuilding(int $areaId, string $name): array
    {
        $clean = trim($name);
        if ($clean === '' || $areaId <= 0) return ['ok' => false, 'error' => 'Thông tin tòa nhà không hợp lệ.'];
        try {
            $this->pdo->prepare("INSERT INTO dorm_building (dorm_area_id, name, status) VALUES (?, ?, 'ACTIVE')")->execute([$areaId, $clean]);
            return ['ok' => true];
        } catch (\PDOException) {
            return ['ok' => false, 'error' => 'Tên tòa nhà đã tồn tại trong khu này.'];
        }
    }

    /** @return array{ok: bool, error?: string} */
    public function createFloor(int $buildingId, int $floorNumber): array
    {
        if ($buildingId <= 0 || $floorNumber < 0) return ['ok' => false, 'error' => 'Thông tin tầng không hợp lệ.'];
        try {
            $this->pdo->prepare("INSERT INTO dorm_floor (dorm_building_id, floor_number, status) VALUES (?, ?, 'ACTIVE')")->execute([$buildingId, $floorNumber]);
            return ['ok' => true];
        } catch (\PDOException) {
            return ['ok' => false, 'error' => 'Tầng này đã tồn tại trong tòa nhà.'];
        }
    }

    /** @param array<string, mixed> $input @return array{ok: bool, error?: string} */
    public function createRoom(array $input): array
    {
        $floorId = (int) ($input['dorm_floor_id'] ?? 0);
        $name = trim((string) ($input['name'] ?? ''));
        $capacity = (int) ($input['capacity'] ?? 4);
        $gender = (string) ($input['gender'] ?? 'MALE');
        $standard = (string) ($input['standard'] ?? 'STANDARD');
        $hasAc = !empty($input['has_air_conditioning']) ? 1 : 0;

        if ($floorId <= 0 || $name === '' || !in_array($capacity, [4, 6, 8], true)) {
            return ['ok' => false, 'error' => 'Thông tin phòng không hợp lệ.'];
        }
        try {
            $this->pdo->prepare(
                "INSERT INTO dorm_room (dorm_floor_id, name, capacity, gender, has_air_conditioning, standard, status, is_utilities_cut)
                 VALUES (?, ?, ?, ?, ?, ?, 'AVAILABLE', 0)"
            )->execute([$floorId, $name, $capacity, $gender, $hasAc, $standard]);
            return ['ok' => true];
        } catch (\PDOException $e) {
            return ['ok' => false, 'error' => 'Không thể tạo phòng (có thể trùng tên trên cùng tầng).'];
        }
    }

    /** @return array{ok: bool, error?: string} */
    public function createBed(int $roomId, string $bedType): array
    {
        if ($roomId <= 0 || !in_array($bedType, ['SINGLE', 'LOWER', 'UPPER'], true)) {
            return ['ok' => false, 'error' => 'Thông tin giường không hợp lệ.'];
        }
        $this->pdo->prepare("INSERT INTO bed (dorm_room_id, bed_type, status) VALUES (?, ?, 'VACANT')")->execute([$roomId, $bedType]);
        return ['ok' => true];
    }

    /** @return array{ok: bool, error?: string} */
    public function updateRoomPrice(int $priceId, float $monthlyPrice): array
    {
        if ($monthlyPrice < 0) return ['ok' => false, 'error' => 'Đơn giá không được âm.'];
        $this->pdo->prepare('UPDATE room_price SET monthly_price = ? WHERE id = ?')->execute([$monthlyPrice, $priceId]);
        return ['ok' => true];
    }

    // =========================================================================
    // UC-50 & UC-45: RESIDENCE REGISTRATION (5 months fixed)
    // =========================================================================

    /**
     * @return array{ok: bool, error?: string, id?: int}
     */
    public function registerResidence(int $studentId, int $roomPriceId, string $term, string $startDate): array
    {
        $cleanTerm = trim($term);
        if ($cleanTerm === '' || strtotime($startDate) === false) {
            return ['ok' => false, 'error' => 'Vui lòng chọn học kỳ và ngày bắt đầu hợp lệ.'];
        }

        // CN-34: Block if student has unpaid DORM_ROOM invoice (UTILITY does NOT block!)
        if ($this->financeRepo->hasUnpaidInvoice($studentId, 'DORM_ROOM')) {
            return ['ok' => false, 'error' => 'Bạn đang có hóa đơn tiền phòng chưa thanh toán. Vui lòng thanh toán trước khi đăng ký mới.'];
        }

        $price = $this->repo->findRoomPrice($roomPriceId);
        if ($price === null) {
            return ['ok' => false, 'error' => 'Loại phòng / mức giá không hợp lệ.'];
        }

        // Prevent duplicate registration for same term
        $dup = $this->pdo->prepare(
            "SELECT 1 FROM residence_registration
             WHERE student_id = ? AND term = ? AND status NOT IN ('CANCELLED', 'REJECTED')
             LIMIT 1"
        );
        $dup->execute([$studentId, $cleanTerm]);
        if ($dup->fetchColumn() !== false) {
            return ['ok' => false, 'error' => 'Bạn đã có đăng ký lưu trú cho học kỳ này rồi.'];
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                "INSERT INTO residence_registration (student_id, room_price_id, term, month_count, start_date, status, created_at)
                 VALUES (?, ?, ?, ?, ?, 'PENDING', NOW())"
            )->execute([$studentId, $roomPriceId, $cleanTerm, self::TERM_MONTHS, $startDate]);
            $regId = (int) $this->pdo->lastInsertId();

            $this->tasks->create('DORM', 'DORM_REGISTRATION', $regId, 'OPEN');
            $this->pdo->commit();
            return ['ok' => true, 'id' => $regId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /** @return array{ok: bool, error?: string} */
    public function uploadSupplement(int $regId, int $studentId, string $fileUrl): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM residence_registration WHERE id = ? LIMIT 1');
        $stmt->execute([$regId]);
        $reg = $stmt->fetch();
        if ($reg === false || (int) $reg['student_id'] !== $studentId || $reg['status'] !== 'NEED_SUPPLEMENT') {
            return ['ok' => false, 'error' => 'Không thể bổ sung giấy tờ cho đăng ký này.'];
        }
        $this->pdo->prepare(
            "UPDATE residence_registration SET supplement_file_url = ?, status = 'PENDING' WHERE id = ?"
        )->execute([$fileUrl, $regId]);
        return ['ok' => true];
    }

    /**
     * UC-45: Manager reviews registration (supplement / approve + invoice / reject).
     *
     * @return array{ok: bool, error?: string, invoice_id?: int|null}
     */
    public function reviewRegistration(
        int $regId,
        int $managerId,
        string $action,
        string $note = '',
        string $paymentDueDate = ''
    ): array {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT rr.*, rp.monthly_price
                 FROM residence_registration rr
                 INNER JOIN room_price rp ON rp.id = rr.room_price_id
                 WHERE rr.id = ? FOR UPDATE'
            );
            $stmt->execute([$regId]);
            $reg = $stmt->fetch();
            if ($reg === false) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy đăng ký lưu trú.'];
            }

            $studentId = (int) $reg['student_id'];
            $invoiceId = null;

            if ($action === 'supplement') {
                if (!in_array($reg['status'], ['PENDING', 'NEED_SUPPLEMENT'], true)) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Trạng thái hiện tại không thể yêu cầu bổ sung.'];
                }
                $this->pdo->prepare(
                    "UPDATE residence_registration SET status = 'NEED_SUPPLEMENT', reviewer_id = ?, review_note = ? WHERE id = ?"
                )->execute([$managerId, trim($note) ?: 'Vui lòng bổ sung giấy tờ theo yêu cầu.', $regId]);
                $this->notifications->send($studentId, "Đăng ký lưu trú #{$regId} cần bổ sung giấy tờ: " . (trim($note) ?: 'Kiểm tra chi tiết tại mục Ký túc xá.'));
            } elseif ($action === 'approve') {
                if (!in_array($reg['status'], ['PENDING', 'NEED_SUPPLEMENT'], true)) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Đăng ký không ở trạng thái chờ duyệt.'];
                }
                $due = ($paymentDueDate !== '' && strtotime($paymentDueDate) !== false)
                    ? $paymentDueDate
                    : date('Y-m-d', strtotime('+7 days'));
                $totalAmount = (float) $reg['monthly_price'] * (int) $reg['month_count'];
                $invoiceId = $this->finance->createInvoice($studentId, 'DORM_ROOM', $totalAmount, $due);

                $this->pdo->prepare(
                    "UPDATE residence_registration
                     SET status = 'AWAITING_PAYMENT', reviewer_id = ?, invoice_id = ?, payment_due_date = ?, review_note = ?
                     WHERE id = ?"
                )->execute([$managerId, $invoiceId, $due, trim($note) ?: null, $regId]);
                $this->tasks->markDoneByRef('DORM_REGISTRATION', $regId);
                $this->notifications->send(
                    $studentId,
                    "Đăng ký lưu trú #{$regId} đã được duyệt! Vui lòng thanh toán hóa đơn tiền phòng " . format_vnd($totalAmount) . ' trước ngày ' . format_date($due) . '.'
                );
            } elseif ($action === 'reject') {
                if (!in_array($reg['status'], ['PENDING', 'NEED_SUPPLEMENT', 'AWAITING_PAYMENT', 'APPROVED'], true)) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Không thể từ chối đăng ký ở trạng thái hiện tại.'];
                }
                if (!empty($reg['invoice_id'])) {
                    $this->finance->cancelInvoice((int) $reg['invoice_id']);
                }
                $this->pdo->prepare(
                    "UPDATE residence_registration SET status = 'REJECTED', reviewer_id = ?, review_note = ? WHERE id = ?"
                )->execute([$managerId, trim($note) ?: 'Không đủ điều kiện lưu trú.', $regId]);
                $this->tasks->markDoneByRef('DORM_REGISTRATION', $regId);
                $this->notifications->send($studentId, "Đăng ký lưu trú #{$regId} đã bị từ chối. " . trim($note));
            } else {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Hành động không hợp lệ.'];
            }

            $this->pdo->commit();
            return ['ok' => true, 'invoice_id' => $invoiceId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * UC-51: Student cancels registration (if already PAID, refunds full fee to wallet! CN-33).
     *
     * @return array{ok: bool, error?: string}
     */
    public function cancelRegistrationByStudent(int $regId, int $studentId): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM residence_registration WHERE id = ? FOR UPDATE');
            $stmt->execute([$regId]);
            $reg = $stmt->fetch();
            if ($reg === false || (int) $reg['student_id'] !== $studentId) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy đăng ký lưu trú.'];
            }
            if (in_array($reg['status'], ['CANCELLED', 'REJECTED'], true)) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Đăng ký đã được hủy hoặc từ chối trước đó.'];
            }

            if (!empty($reg['invoice_id'])) {
                $this->finance->cancelInvoice((int) $reg['invoice_id']);
            }

            // If bed already assigned, end residence & free bed
            $resStmt = $this->pdo->prepare('SELECT id, bed_id FROM residence WHERE registration_id = ? LIMIT 1');
            $resStmt->execute([$regId]);
            $res = $resStmt->fetch();
            if ($res !== false) {
                $this->pdo->prepare("UPDATE residence SET status = 'ENDED' WHERE id = ?")->execute([(int) $res['id']]);
                $this->pdo->prepare("UPDATE bed SET status = 'VACANT' WHERE id = ?")->execute([(int) $res['bed_id']]);
                $this->syncRoomOccupancyStatusByBed((int) $res['bed_id']);
            }

            $this->pdo->prepare("UPDATE residence_registration SET status = 'CANCELLED' WHERE id = ?")->execute([$regId]);
            $this->tasks->markCancelledByRef('DORM_REGISTRATION', $regId);

            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * UC-46: Assign vacant bed (gender-checked!) and create ACTIVE residence after payment.
     *
     * @return array{ok: bool, error?: string, residence_id?: int}
     */
    public function assignBed(int $regId, int $bedId): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT rr.*, a.gender AS student_gender
                 FROM residence_registration rr
                 INNER JOIN account a ON a.id = rr.student_id
                 WHERE rr.id = ? FOR UPDATE'
            );
            $stmt->execute([$regId]);
            $reg = $stmt->fetch();
            if ($reg === false || $reg['status'] !== 'APPROVED') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Chỉ xếp giường cho đăng ký đã thanh toán (Đã duyệt).'];
            }

            $exists = $this->pdo->prepare('SELECT 1 FROM residence WHERE registration_id = ? LIMIT 1');
            $exists->execute([$regId]);
            if ($exists->fetchColumn() !== false) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Đăng ký này đã được xếp giường rồi.'];
            }

            $bStmt = $this->pdo->prepare(
                'SELECT bd.*, r.gender AS room_gender, r.name AS room_name
                 FROM bed bd INNER JOIN dorm_room r ON r.id = bd.dorm_room_id
                 WHERE bd.id = ? FOR UPDATE'
            );
            $bStmt->execute([$bedId]);
            $bed = $bStmt->fetch();
            if ($bed === false || $bed['status'] !== 'VACANT') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Giường đã chọn không còn trống.'];
            }

            if (!empty($reg['student_gender']) && in_array($reg['student_gender'], ['MALE', 'FEMALE'], true) && $reg['student_gender'] !== $bed['room_gender']) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Giới tính sinh viên không khớp với giới tính của phòng.'];
            }

            $endDate = date('Y-m-d', strtotime($reg['start_date'] . ' +' . (int) $reg['month_count'] . ' months'));
            $this->pdo->prepare(
                "INSERT INTO residence (registration_id, bed_id, start_date, end_date, status)
                 VALUES (?, ?, ?, ?, 'ACTIVE')"
            )->execute([$regId, $bedId, $reg['start_date'], $endDate]);
            $residenceId = (int) $this->pdo->lastInsertId();

            $this->pdo->prepare("UPDATE bed SET status = 'OCCUPIED' WHERE id = ?")->execute([$bedId]);
            $this->syncRoomOccupancyStatusByBed($bedId);

            $this->notifications->send(
                (int) $reg['student_id'],
                "Bạn đã được xếp vào phòng {$bed['room_name']} (giường #{$bedId}) từ " . format_date($reg['start_date']) . ' đến ' . format_date($endDate) . '.'
            );

            $this->pdo->commit();
            return ['ok' => true, 'residence_id' => $residenceId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    // =========================================================================
    // UC-52 & UC-47: RESIDENCE CHANGE REQUESTS (EXTEND, TRANSFER, TERMINATE)
    // =========================================================================

    /** @return array{ok: bool, error?: string} */
    public function submitChangeRequest(int $studentId, int $residenceId, string $changeType, ?string $newEndDate = null): array
    {
        if (!in_array($changeType, ['EXTEND', 'TRANSFER', 'TERMINATE'], true)) {
            return ['ok' => false, 'error' => 'Loại yêu cầu không hợp lệ.'];
        }
        $res = $this->repo->findActiveResidenceByStudent($studentId);
        if ($res === null || (int) $res['id'] !== $residenceId) {
            return ['ok' => false, 'error' => 'Không tìm thấy thông tin lưu trú đang hoạt động.'];
        }
        if ($changeType === 'EXTEND' && (empty($newEndDate) || strtotime($newEndDate) === false)) {
            return ['ok' => false, 'error' => 'Vui lòng chọn ngày kết thúc mới khi gia hạn.'];
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                "INSERT INTO residence_change_request (residence_id, change_type, new_end_date, status)
                 VALUES (?, ?, ?, 'PENDING')"
            )->execute([$residenceId, $changeType, $changeType === 'EXTEND' ? $newEndDate : null]);
            $reqId = (int) $this->pdo->lastInsertId();
            $this->tasks->create('DORM', 'RESIDENCE_CHANGE', $reqId, 'OPEN');
            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /** @return array{ok: bool, error?: string} */
    public function processChangeRequest(int $reqId, bool $approve, ?int $targetBedId = null): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT rc.*, res.bed_id AS old_bed_id, res.end_date AS old_end_date, rr.student_id, rp.monthly_price, a.gender AS student_gender
                 FROM residence_change_request rc
                 INNER JOIN residence res ON res.id = rc.residence_id
                 INNER JOIN residence_registration rr ON rr.id = res.registration_id
                 INNER JOIN room_price rp ON rp.id = rr.room_price_id
                 INNER JOIN account a ON a.id = rr.student_id
                 WHERE rc.id = ? FOR UPDATE'
            );
            $stmt->execute([$reqId]);
            $rc = $stmt->fetch();
            if ($rc === false || $rc['status'] !== 'PENDING') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Yêu cầu thay đổi không ở trạng thái Chờ duyệt.'];
            }

            $studentId = (int) $rc['student_id'];

            if (!$approve) {
                $this->pdo->prepare("UPDATE residence_change_request SET status = 'REJECTED' WHERE id = ?")->execute([$reqId]);
                $this->tasks->markDoneByRef('RESIDENCE_CHANGE', $reqId);
                $this->notifications->send($studentId, "Yêu cầu thay đổi lưu trú #{$reqId} đã bị từ chối.");
                $this->pdo->commit();
                return ['ok' => true];
            }

            if ($rc['change_type'] === 'EXTEND') {
                $fee = (float) $rc['monthly_price'] * self::TERM_MONTHS;
                $invId = $this->finance->createInvoice($studentId, 'DORM_ROOM', $fee, date('Y-m-d', strtotime('+7 days')));
                $this->pdo->prepare("UPDATE residence_change_request SET status = 'AWAITING_PAYMENT', invoice_id = ? WHERE id = ?")
                    ->execute([$invId, $reqId]);
                $this->notifications->send($studentId, "Yêu cầu gia hạn #{$reqId} đã duyệt. Vui lòng thanh toán hóa đơn " . format_vnd($fee) . '.');
            } elseif ($rc['change_type'] === 'TRANSFER') {
                if ($targetBedId === null || $targetBedId <= 0) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Vui lòng chọn giường đích khi duyệt chuyển phòng.'];
                }
                $bStmt = $this->pdo->prepare(
                    'SELECT bd.*, r.gender AS room_gender FROM bed bd INNER JOIN dorm_room r ON r.id = bd.dorm_room_id WHERE bd.id = ? FOR UPDATE'
                );
                $bStmt->execute([$targetBedId]);
                $newBed = $bStmt->fetch();
                if ($newBed === false || $newBed['status'] !== 'VACANT') {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Giường chuyển đến không còn trống.'];
                }
                if (!empty($rc['student_gender']) && in_array($rc['student_gender'], ['MALE', 'FEMALE'], true) && $rc['student_gender'] !== $newBed['room_gender']) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Giới tính không khớp với phòng chuyển đến.'];
                }
                // Free old bed, occupy new bed (no price difference charged per Fig. 2.21)
                $this->pdo->prepare("UPDATE bed SET status = 'VACANT' WHERE id = ?")->execute([(int) $rc['old_bed_id']]);
                $this->pdo->prepare("UPDATE bed SET status = 'OCCUPIED' WHERE id = ?")->execute([$targetBedId]);
                $this->pdo->prepare('UPDATE residence SET bed_id = ? WHERE id = ?')->execute([$targetBedId, (int) $rc['residence_id']]);
                $this->pdo->prepare("UPDATE residence_change_request SET status = 'APPROVED', target_bed_id = ? WHERE id = ?")->execute([$targetBedId, $reqId]);
                $this->syncRoomOccupancyStatusByBed((int) $rc['old_bed_id']);
                $this->syncRoomOccupancyStatusByBed($targetBedId);
                $this->notifications->send($studentId, "Yêu cầu chuyển phòng #{$reqId} đã được duyệt (giường mới #{$targetBedId}).");
            } elseif ($rc['change_type'] === 'TERMINATE') {
                $this->pdo->prepare("UPDATE residence SET status = 'ENDED' WHERE id = ?")->execute([(int) $rc['residence_id']]);
                $this->pdo->prepare("UPDATE bed SET status = 'VACANT' WHERE id = ?")->execute([(int) $rc['old_bed_id']]);
                $this->pdo->prepare("UPDATE residence_change_request SET status = 'APPROVED' WHERE id = ?")->execute([$reqId]);
                $this->syncRoomOccupancyStatusByBed((int) $rc['old_bed_id']);
                $this->notifications->send($studentId, "Yêu cầu chấm dứt lưu trú #{$reqId} đã được duyệt.");
            }

            $this->tasks->markDoneByRef('RESIDENCE_CHANGE', $reqId);
            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    // =========================================================================
    // UC-48 & UC-49: ROOM HEAD & UTILITY INVOICES
    // =========================================================================

    /** @return array{ok: bool, error?: string} */
    public function assignRoomHead(int $roomId, int $studentId): array
    {
        try {
            $this->pdo->prepare('UPDATE dorm_room SET room_head_id = ? WHERE id = ?')->execute([$studentId, $roomId]);
            $this->notifications->send($studentId, 'Bạn đã được phân công làm trưởng phòng ký túc xá.');
            return ['ok' => true];
        } catch (\PDOException) {
            return ['ok' => false, 'error' => 'Sinh viên này đang là trưởng phòng của phòng khác.'];
        }
    }

    /** @return array{ok: bool, error?: string, invoice_id?: int} */
    public function issueUtilityInvoice(int $roomId, float $amount, string $dueDate): array
    {
        if ($amount <= 0 || strtotime($dueDate) === false) {
            return ['ok' => false, 'error' => 'Số tiền hoặc hạn thanh toán không hợp lệ.'];
        }
        $stmt = $this->pdo->prepare('SELECT name, room_head_id FROM dorm_room WHERE id = ? LIMIT 1');
        $stmt->execute([$roomId]);
        $room = $stmt->fetch();
        if ($room === false) {
            return ['ok' => false, 'error' => 'Không tìm thấy phòng.'];
        }
        if (empty($room['room_head_id'])) {
            return ['ok' => false, 'error' => 'Phòng chưa có trưởng phòng. Vui lòng chọn trưởng phòng trước khi lập hóa đơn điện nước.'];
        }

        $headId = (int) $room['room_head_id'];
        $invId = $this->finance->createInvoice($headId, 'UTILITY', $amount, $dueDate, $roomId);
        $this->notifications->send(
            $headId,
            "Hóa đơn điện nước phòng {$room['name']}: " . format_vnd($amount) . ', hạn thanh toán ' . format_date($dueDate) . '. Quá hạn sẽ ngắt điện nước phòng.'
        );
        return ['ok' => true, 'invoice_id' => $invId];
    }

    private function syncRoomOccupancyStatusByBed(int $bedId): void
    {
        $rStmt = $this->pdo->prepare('SELECT dorm_room_id FROM bed WHERE id = ? LIMIT 1');
        $rStmt->execute([$bedId]);
        $roomId = $rStmt->fetchColumn();
        if ($roomId === false) return;

        $vStmt = $this->pdo->prepare("SELECT COUNT(*) FROM bed WHERE dorm_room_id = ? AND status = 'VACANT'");
        $vStmt->execute([(int) $roomId]);
        $vacant = (int) $vStmt->fetchColumn();
        $newStatus = $vacant > 0 ? 'AVAILABLE' : 'FULL';
        $this->pdo->prepare("UPDATE dorm_room SET status = ? WHERE id = ? AND status IN ('AVAILABLE', 'FULL')")
            ->execute([$newStatus, (int) $roomId]);
    }
}
