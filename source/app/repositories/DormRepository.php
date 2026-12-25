<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class DormRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /** @return array<int, array<string, mixed>> */
    public function listRoomPrices(): array
    {
        return $this->pdo->query(
            'SELECT * FROM room_price ORDER BY has_air_conditioning ASC, capacity DESC, FIELD(standard, "STANDARD", "NEW_AREA", "REPAINTED")'
        )->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findRoomPrice(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM room_price WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function listAreas(): array
    {
        return $this->pdo->query('SELECT * FROM dorm_area ORDER BY name ASC')->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listBuildings(): array
    {
        return $this->pdo->query(
            'SELECT b.*, a.name AS area_name FROM dorm_building b INNER JOIN dorm_area a ON a.id = b.dorm_area_id ORDER BY a.name, b.name'
        )->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listFloors(): array
    {
        return $this->pdo->query(
            'SELECT f.*, b.name AS building_name, a.name AS area_name
             FROM dorm_floor f
             INNER JOIN dorm_building b ON b.id = f.dorm_building_id
             INNER JOIN dorm_area a ON a.id = b.dorm_area_id
             ORDER BY a.name, b.name, f.floor_number'
        )->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listRooms(): array
    {
        return $this->pdo->query(
            'SELECT r.*, f.floor_number, b.name AS building_name, a.name AS area_name,
                    rp.monthly_price,
                    rh.full_name AS room_head_name,
                    (SELECT COUNT(*) FROM bed bd WHERE bd.dorm_room_id = r.id) AS total_beds,
                    (SELECT COUNT(*) FROM bed bd WHERE bd.dorm_room_id = r.id AND bd.status = "VACANT") AS vacant_beds
             FROM dorm_room r
             INNER JOIN dorm_floor f ON f.id = r.dorm_floor_id
             INNER JOIN dorm_building b ON b.id = f.dorm_building_id
             INNER JOIN dorm_area a ON a.id = b.dorm_area_id
             INNER JOIN room_price rp ON rp.capacity = r.capacity AND rp.standard = r.standard AND rp.has_air_conditioning = r.has_air_conditioning
             LEFT JOIN account rh ON rh.id = r.room_head_id
             ORDER BY a.name, b.name, f.floor_number, r.name'
        )->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listVacantBeds(?string $gender = null): array
    {
        $where = ["bd.status = 'VACANT'", "r.status IN ('AVAILABLE', 'FULL')"];
        $params = [];
        if ($gender !== null && in_array($gender, ['MALE', 'FEMALE'], true)) {
            $where[] = 'r.gender = ?';
            $params[] = $gender;
        }
        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->pdo->prepare(
            "SELECT bd.*, r.name AS room_name, r.gender, r.capacity, r.standard, r.has_air_conditioning,
                    f.floor_number, b.name AS building_name, a.name AS area_name
             FROM bed bd
             INNER JOIN dorm_room r ON r.id = bd.dorm_room_id
             INNER JOIN dorm_floor f ON f.id = r.dorm_floor_id
             INNER JOIN dorm_building b ON b.id = f.dorm_building_id
             INNER JOIN dorm_area a ON a.id = b.dorm_area_id
             {$whereSql}
             ORDER BY a.name, b.name, r.name, bd.id"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listRegistrationsByStudent(int $studentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT rr.*, rp.capacity, rp.standard, rp.has_air_conditioning, rp.monthly_price,
                    i.amount AS invoice_amount, i.status AS invoice_status, i.due_date AS invoice_due_date,
                    res.id AS residence_id, res.bed_id, res.status AS residence_status
             FROM residence_registration rr
             INNER JOIN room_price rp ON rp.id = rr.room_price_id
             LEFT JOIN invoice i ON i.id = rr.invoice_id
             LEFT JOIN residence res ON res.registration_id = rr.id
             WHERE rr.student_id = ?
             ORDER BY rr.created_at DESC, rr.id DESC'
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listRegistrationsForManager(): array
    {
        return $this->pdo->query(
            "SELECT rr.*, rp.capacity, rp.standard, rp.has_air_conditioning, rp.monthly_price,
                    a.full_name AS student_name, a.vku_email AS student_email, a.gender AS student_gender,
                    i.amount AS invoice_amount, i.status AS invoice_status,
                    res.id AS residence_id, res.bed_id
             FROM residence_registration rr
             INNER JOIN room_price rp ON rp.id = rr.room_price_id
             INNER JOIN account a ON a.id = rr.student_id
             LEFT JOIN invoice i ON i.id = rr.invoice_id
             LEFT JOIN residence res ON res.registration_id = rr.id
             ORDER BY FIELD(rr.status, 'PENDING', 'NEED_SUPPLEMENT', 'AWAITING_PAYMENT', 'APPROVED', 'REJECTED', 'CANCELLED'), rr.created_at DESC"
        )->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findActiveResidenceByStudent(int $studentId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT res.*, rr.term, rr.student_id, bd.bed_type,
                    r.id AS dorm_room_id, r.name AS room_name, r.gender, r.room_head_id, r.is_utilities_cut,
                    f.floor_number, b.name AS building_name, a.name AS area_name,
                    rp.monthly_price
             FROM residence res
             INNER JOIN residence_registration rr ON rr.id = res.registration_id
             INNER JOIN bed bd ON bd.id = res.bed_id
             INNER JOIN dorm_room r ON r.id = bd.dorm_room_id
             INNER JOIN dorm_floor f ON f.id = r.dorm_floor_id
             INNER JOIN dorm_building b ON b.id = f.dorm_building_id
             INNER JOIN dorm_area a ON a.id = b.dorm_area_id
             INNER JOIN room_price rp ON rp.id = rr.room_price_id
             WHERE rr.student_id = ? AND res.status IN ('ACTIVE', 'EXPIRING')
             ORDER BY res.id DESC LIMIT 1"
        );
        $stmt->execute([$studentId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function listChangeRequestsByStudent(int $studentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT rc.*, i.amount AS invoice_amount, i.status AS invoice_status
             FROM residence_change_request rc
             INNER JOIN residence res ON res.id = rc.residence_id
             INNER JOIN residence_registration rr ON rr.id = res.registration_id
             LEFT JOIN invoice i ON i.id = rc.invoice_id
             WHERE rr.student_id = ?
             ORDER BY rc.id DESC'
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listChangeRequestsForManager(): array
    {
        return $this->pdo->query(
            "SELECT rc.*, rr.student_id, a.full_name AS student_name, a.gender AS student_gender,
                    r.name AS current_room_name, res.bed_id AS current_bed_id, res.end_date AS current_end_date,
                    rp.monthly_price, i.status AS invoice_status, i.amount AS invoice_amount
             FROM residence_change_request rc
             INNER JOIN residence res ON res.id = rc.residence_id
             INNER JOIN residence_registration rr ON rr.id = res.registration_id
             INNER JOIN room_price rp ON rp.id = rr.room_price_id
             INNER JOIN account a ON a.id = rr.student_id
             INNER JOIN bed bd ON bd.id = res.bed_id
             INNER JOIN dorm_room r ON r.id = bd.dorm_room_id
             LEFT JOIN invoice i ON i.id = rc.invoice_id
             ORDER BY FIELD(rc.status, 'PENDING', 'AWAITING_PAYMENT', 'APPROVED', 'REJECTED', 'CANCELLED'), rc.id DESC"
        )->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listResidentsOfRoom(int $roomId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DISTINCT a.id, a.full_name, a.vku_email
             FROM residence res
             INNER JOIN bed bd ON bd.id = res.bed_id
             INNER JOIN residence_registration rr ON rr.id = res.registration_id
             INNER JOIN account a ON a.id = rr.student_id
             WHERE bd.dorm_room_id = ? AND res.status IN ('ACTIVE', 'EXPIRING')
             ORDER BY a.full_name ASC"
        );
        $stmt->execute([$roomId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listUtilityInvoices(): array
    {
        return $this->pdo->query(
            "SELECT i.*, r.name AS room_name, r.is_utilities_cut, a.full_name AS room_head_name
             FROM invoice i
             INNER JOIN dorm_room r ON r.id = i.dorm_room_id
             INNER JOIN account a ON a.id = i.student_id
             WHERE i.invoice_type = 'UTILITY'
             ORDER BY FIELD(i.status, 'UNPAID', 'PAID', 'CANCELLED'), i.due_date ASC, i.id DESC"
        )->fetchAll();
    }
}
