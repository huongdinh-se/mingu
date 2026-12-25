<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\EventRepository;
use App\Repositories\TaskRepository;
use PDO;

final class EventService
{
    public const EVENT_TYPES = [
        'SEMINAR', 'CONTEST', 'EXTRACURRICULAR', 'ARTS', 'SPORTS',
        'VOLUNTEER', 'ACADEMIC', 'CLUB', 'FESTIVAL', 'ORIENTATION',
    ];
    public const FORMATS = ['OFFLINE', 'ONLINE', 'HYBRID'];
    public const STATUSES = ['UPCOMING', 'ONGOING', 'ENDED', 'CANCELLED'];

    private PDO $pdo;
    private EventRepository $repo;
    private TaskRepository $tasks;
    private NotificationService $notifications;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->repo = new EventRepository($this->pdo);
        $this->tasks = new TaskRepository($this->pdo);
        $this->notifications = new NotificationService($this->pdo);
    }

    /**
     * UC-27: Create or update an event. Newly created events ALWAYS start in UPCOMING.
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, error?: string, id?: int}
     */
    public function saveEvent(?int $id, int $organizerId, array $input, ?string $imageUrl = null): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $type = trim((string) ($input['event_type'] ?? ''));
        $desc = trim((string) ($input['description'] ?? ''));
        $points = (int) ($input['training_points'] ?? 0);
        $eventTime = str_replace('T', ' ', trim((string) ($input['event_time'] ?? '')));
        $deadline = str_replace('T', ' ', trim((string) ($input['registration_deadline'] ?? '')));
        $maxP = (int) ($input['max_participants'] ?? 0);
        $format = trim((string) ($input['format'] ?? ''));
        $location = trim((string) ($input['location'] ?? ''));
        $joinLink = trim((string) ($input['join_link'] ?? ''));

        if ($name === '' || $desc === '' || !in_array($type, self::EVENT_TYPES, true) || !in_array($format, self::FORMATS, true)) {
            return ['ok' => false, 'error' => 'Vui lòng nhập đầy đủ thông tin sự kiện hợp lệ.'];
        }
        if ($maxP <= 0) {
            return ['ok' => false, 'error' => 'Số người tối đa phải lớn hơn 0.'];
        }
        if (in_array($format, ['OFFLINE', 'HYBRID'], true) && $location === '') {
            return ['ok' => false, 'error' => 'Sự kiện trực tiếp hoặc kết hợp bắt buộc có địa điểm.'];
        }
        $etTs = strtotime($eventTime);
        $dlTs = strtotime($deadline);
        if ($etTs === false || $dlTs === false) {
            return ['ok' => false, 'error' => 'Thời gian diễn ra hoặc hạn đăng ký không hợp lệ.'];
        }
        if ($dlTs > $etTs) {
            return ['ok' => false, 'error' => 'Hạn đăng ký không được sau thời gian diễn ra.'];
        }

        $etFormatted = date('Y-m-d H:i:s', $etTs);
        $dlFormatted = date('Y-m-d H:i:s', $dlTs);

        if ($id !== null && $id > 0) {
            $existing = $this->repo->findById($id);
            if ($existing === null) {
                return ['ok' => false, 'error' => 'Không tìm thấy sự kiện.'];
            }
            $img = $imageUrl ?? $existing['image_url'];
            $this->pdo->prepare(
                'UPDATE `event`
                 SET name = ?, event_type = ?, image_url = ?, description = ?, training_points = ?,
                     event_time = ?, location = ?, max_participants = ?, registration_deadline = ?,
                     format = ?, join_link = ?
                 WHERE id = ?'
            )->execute([
                $name, $type, $img, $desc, $points, $etFormatted,
                $location !== '' ? $location : null, $maxP, $dlFormatted,
                $format, $joinLink !== '' ? $joinLink : null, $id,
            ]);
            return ['ok' => true, 'id' => $id];
        }

        $this->pdo->prepare(
            "INSERT INTO `event` (organizer_id, name, event_type, image_url, description, training_points,
                                  event_time, location, max_participants, registration_deadline, format, join_link, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'UPCOMING')"
        )->execute([
            $organizerId, $name, $type, $imageUrl, $desc, $points, $etFormatted,
            $location !== '' ? $location : null, $maxP, $dlFormatted,
            $format, $joinLink !== '' ? $joinLink : null,
        ]);
        return ['ok' => true, 'id' => (int) $this->pdo->lastInsertId()];
    }

    /**
     * Update event lifecycle status (UPCOMING -> ONGOING -> ENDED).
     *
     * @return array{ok: bool, error?: string}
     */
    public function updateStatus(int $eventId, string $newStatus): array
    {
        if (!in_array($newStatus, ['UPCOMING', 'ONGOING', 'ENDED'], true)) {
            return ['ok' => false, 'error' => 'Trạng thái không hợp lệ.'];
        }
        $ev = $this->repo->findById($eventId);
        if ($ev === null) {
            return ['ok' => false, 'error' => 'Không tìm thấy sự kiện.'];
        }
        if ($ev['status'] === 'CANCELLED') {
            return ['ok' => false, 'error' => 'Sự kiện đã hủy không thể đổi trạng thái.'];
        }
        $this->pdo->prepare('UPDATE `event` SET status = ? WHERE id = ?')->execute([$newStatus, $eventId]);
        return ['ok' => true];
    }

    /**
     * UC-28: Cancel event and notify all REGISTERED students.
     *
     * @return array{ok: bool, error?: string}
     */
    public function cancelEvent(int $eventId): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM `event` WHERE id = ? FOR UPDATE');
            $stmt->execute([$eventId]);
            $ev = $stmt->fetch();
            if ($ev === false) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy sự kiện.'];
            }
            if ($ev['status'] === 'CANCELLED') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Sự kiện đã bị hủy trước đó.'];
            }

            $this->pdo->prepare("UPDATE `event` SET status = 'CANCELLED' WHERE id = ?")->execute([$eventId]);
            $studentIds = $this->repo->listRegisteredStudentIds($eventId);
            if (!empty($studentIds)) {
                $this->notifications->sendMany(
                    $studentIds,
                    "Sự kiện \"{$ev['name']}\" đã bị hủy. Mong bạn thông cảm và theo dõi các sự kiện khác."
                );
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

    /**
     * UC-31: Student registers for an UPCOMING event (before deadline & under max_participants).
     *
     * @return array{ok: bool, error?: string}
     */
    public function register(int $eventId, int $studentId): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM `event` WHERE id = ? FOR UPDATE');
            $stmt->execute([$eventId]);
            $ev = $stmt->fetch();
            if ($ev === false) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy sự kiện.'];
            }
            if ($ev['status'] !== 'UPCOMING') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Chỉ có thể đăng ký khi sự kiện ở trạng thái Sắp diễn ra.'];
            }
            if (strtotime((string) $ev['registration_deadline']) < time()) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Đã hết hạn đăng ký tham gia sự kiện.'];
            }

            $cStmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM event_registration WHERE event_id = ? AND status = 'REGISTERED'"
            );
            $cStmt->execute([$eventId]);
            if ((int) $cStmt->fetchColumn() >= (int) $ev['max_participants']) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Sự kiện đã đủ số lượng người đăng ký.'];
            }

            $exStmt = $this->pdo->prepare('SELECT id, status FROM event_registration WHERE event_id = ? AND student_id = ? LIMIT 1');
            $exStmt->execute([$eventId, $studentId]);
            $existing = $exStmt->fetch();

            if ($existing !== false) {
                if ($existing['status'] === 'REGISTERED') {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Bạn đã đăng ký sự kiện này rồi.'];
                }
                $this->pdo->prepare("UPDATE event_registration SET status = 'REGISTERED' WHERE id = ?")
                    ->execute([(int) $existing['id']]);
            } else {
                $this->pdo->prepare(
                    "INSERT INTO event_registration (event_id, student_id, status) VALUES (?, ?, 'REGISTERED')"
                )->execute([$eventId, $studentId]);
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

    /**
     * UC-31: Cancel registration (only while UPCOMING and before registration_deadline).
     *
     * @return array{ok: bool, error?: string}
     */
    public function cancelRegistration(int $eventId, int $studentId): array
    {
        $ev = $this->repo->findById($eventId);
        if ($ev === null) {
            return ['ok' => false, 'error' => 'Không tìm thấy sự kiện.'];
        }
        if ($ev['status'] !== 'UPCOMING' || strtotime((string) $ev['registration_deadline']) < time()) {
            return ['ok' => false, 'error' => 'Chỉ có thể hủy đăng ký trong hạn và trước khi sự kiện diễn ra.'];
        }
        $reg = $this->repo->findRegistration($eventId, $studentId);
        if ($reg === null || $reg['status'] !== 'REGISTERED') {
            return ['ok' => false, 'error' => 'Bạn chưa đăng ký sự kiện này.'];
        }
        $this->pdo->prepare("UPDATE event_registration SET status = 'CANCELLED' WHERE id = ?")
            ->execute([(int) $reg['id']]);
        return ['ok' => true];
    }

    /**
     * UC-32: Check-in with captured photo ONLY when event is ONGOING.
     *
     * @return array{ok: bool, error?: string, attendance_id?: int}
     */
    public function checkIn(int $eventId, int $studentId, string $checkinImageUrl): array
    {
        if ($checkinImageUrl === '') {
            return ['ok' => false, 'error' => 'Vui lòng chụp hoặc tải ảnh điểm danh.'];
        }

        $this->pdo->beginTransaction();
        try {
            $ev = $this->repo->findById($eventId);
            if ($ev === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy sự kiện.'];
            }
            if ($ev['status'] !== 'ONGOING') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Điểm danh chỉ mở khi sự kiện đang diễn ra.'];
            }

            $reg = $this->repo->findRegistration($eventId, $studentId);
            if ($reg === null || $reg['status'] !== 'REGISTERED') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Bạn cần đăng ký tham gia sự kiện trước khi điểm danh.'];
            }

            if (!empty($reg['attendance_id'])) {
                $this->pdo->prepare(
                    "UPDATE attendance SET checkin_image_url = ?, attendance_result = 'PENDING', training_point_status = 'PENDING'
                     WHERE id = ?"
                )->execute([$checkinImageUrl, (int) $reg['attendance_id']]);
                $attId = (int) $reg['attendance_id'];
            } else {
                $this->pdo->prepare(
                    "INSERT INTO attendance (event_registration_id, checkin_image_url, attendance_result, training_point_status)
                     VALUES (?, ?, 'PENDING', 'PENDING')"
                )->execute([(int) $reg['id'], $checkinImageUrl]);
                $attId = (int) $this->pdo->lastInsertId();
                $this->tasks->create('EVENT', 'ATTENDANCE', $attId, 'OPEN');
            }

            $this->pdo->commit();
            return ['ok' => true, 'attendance_id' => $attId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * UC-29: Event manager approves/rejects attendance & training points.
     *
     * @return array{ok: bool, error?: string}
     */
    public function reviewAttendance(int $attendanceId, int $managerId, bool $present): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT att.*, er.student_id, e.name AS event_name, e.training_points
                 FROM attendance att
                 INNER JOIN event_registration er ON er.id = att.event_registration_id
                 INNER JOIN `event` e ON e.id = er.event_id
                 WHERE att.id = ? FOR UPDATE'
            );
            $stmt->execute([$attendanceId]);
            $att = $stmt->fetch();
            if ($att === false) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy bản ghi điểm danh.'];
            }

            $result = $present ? 'PRESENT' : 'ABSENT';
            $tpStatus = $present ? 'RECORDED' : 'REJECTED';

            $this->pdo->prepare(
                'UPDATE attendance SET reviewer_id = ?, attendance_result = ?, training_point_status = ? WHERE id = ?'
            )->execute([$managerId, $result, $tpStatus, $attendanceId]);

            $this->tasks->markDoneByRef('ATTENDANCE', $attendanceId);

            $msg = $present
                ? "Điểm danh sự kiện \"{$att['event_name']}\" hợp lệ! Bạn được ghi nhận +{$att['training_points']} điểm rèn luyện."
                : "Điểm danh sự kiện \"{$att['event_name']}\" không hợp lệ (Vắng mặt).";
            $this->notifications->send((int) $att['student_id'], $msg);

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
     * UC-33: Student submits review after event ENDED.
     *
     * @return array{ok: bool, error?: string}
     */
    public function submitReview(int $eventId, int $studentId, int $rating, string $content): array
    {
        $clean = trim($content);
        if ($rating < 1 || $rating > 5) {
            return ['ok' => false, 'error' => 'Số sao đánh giá phải từ 1 đến 5.'];
        }
        if ($clean === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập nội dung đánh giá.'];
        }
        $ev = $this->repo->findById($eventId);
        if ($ev === null || $ev['status'] !== 'ENDED') {
            return ['ok' => false, 'error' => 'Chỉ có thể đánh giá sau khi sự kiện đã kết thúc.'];
        }
        try {
            $this->pdo->prepare(
                'INSERT INTO event_review (event_id, student_id, rating, content) VALUES (?, ?, ?, ?)'
            )->execute([$eventId, $studentId, $rating, $clean]);
            return ['ok' => true];
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                return ['ok' => false, 'error' => 'Bạn đã đánh giá sự kiện này rồi.'];
            }
            throw $e;
        }
    }
}
