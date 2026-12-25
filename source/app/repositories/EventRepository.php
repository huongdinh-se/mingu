<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class EventRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /** @return array<int, array<string, mixed>> */
    public function listEvents(string $search = '', string $type = '', string $status = ''): array
    {
        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(e.name LIKE ? OR e.description LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($type !== '') {
            $where[] = 'e.event_type = ?';
            $params[] = $type;
        }
        if ($status !== '' && in_array($status, ['UPCOMING', 'ONGOING', 'ENDED', 'CANCELLED'], true)) {
            $where[] = 'e.status = ?';
            $params[] = $status;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $this->pdo->prepare(
            "SELECT e.*,
                    a.full_name AS organizer_name,
                    (SELECT COUNT(*) FROM event_registration er WHERE er.event_id = e.id AND er.status = 'REGISTERED') AS registered_count,
                    (SELECT ROUND(AVG(rv.rating), 1) FROM event_review rv WHERE rv.event_id = e.id) AS avg_rating,
                    (SELECT COUNT(*) FROM event_review rv WHERE rv.event_id = e.id) AS review_count
             FROM `event` e
             INNER JOIN account a ON a.id = e.organizer_id
             {$whereSql}
             ORDER BY FIELD(e.status, 'ONGOING', 'UPCOMING', 'ENDED', 'CANCELLED'), e.event_time ASC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT e.*,
                    a.full_name AS organizer_name,
                    (SELECT COUNT(*) FROM event_registration er WHERE er.event_id = e.id AND er.status = 'REGISTERED') AS registered_count
             FROM `event` e
             INNER JOIN account a ON a.id = e.organizer_id
             WHERE e.id = ?
             LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** @return array<string, mixed>|null */
    public function findRegistration(int $eventId, int $studentId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT er.*, att.id AS attendance_id, att.checkin_image_url, att.attendance_result, att.training_point_status
             FROM event_registration er
             LEFT JOIN attendance att ON att.event_registration_id = er.id
             WHERE er.event_id = ? AND er.student_id = ?
             LIMIT 1'
        );
        $stmt->execute([$eventId, $studentId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function listMyRegistrations(int $studentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT er.*, e.name AS event_name, e.event_time, e.status AS event_status, e.training_points,
                    att.checkin_image_url, att.attendance_result, att.training_point_status
             FROM event_registration er
             INNER JOIN `event` e ON e.id = er.event_id
             LEFT JOIN attendance att ON att.event_registration_id = er.id
             WHERE er.student_id = ?
             ORDER BY e.event_time DESC'
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listReviews(int $eventId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT rv.*, a.full_name AS student_name
             FROM event_review rv
             INNER JOIN account a ON a.id = rv.student_id
             WHERE rv.event_id = ?
             ORDER BY rv.id DESC'
        );
        $stmt->execute([$eventId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listAttendancesForManager(?int $eventId = null): array
    {
        $where = $eventId !== null && $eventId > 0 ? 'WHERE e.id = ?' : '';
        $params = $eventId !== null && $eventId > 0 ? [$eventId] : [];
        $stmt = $this->pdo->prepare(
            "SELECT att.*, er.event_id, er.student_id,
                    e.name AS event_name, e.training_points,
                    a.full_name AS student_name, a.vku_email AS student_email
             FROM attendance att
             INNER JOIN event_registration er ON er.id = att.event_registration_id
             INNER JOIN `event` e ON e.id = er.event_id
             INNER JOIN account a ON a.id = er.student_id
             {$where}
             ORDER BY FIELD(att.attendance_result, 'PENDING', 'PRESENT', 'ABSENT'), att.id DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array<int, int> */
    public function listRegisteredStudentIds(int $eventId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT student_id FROM event_registration WHERE event_id = ? AND status = 'REGISTERED'"
        );
        $stmt->execute([$eventId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function totalRecordedPoints(int $studentId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(e.training_points), 0)
             FROM attendance att
             INNER JOIN event_registration er ON er.id = att.event_registration_id
             INNER JOIN `event` e ON e.id = er.event_id
             WHERE er.student_id = ? AND att.training_point_status = 'RECORDED'"
        );
        $stmt->execute([$studentId]);
        return (int) $stmt->fetchColumn();
    }
}
