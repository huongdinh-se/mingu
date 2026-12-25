<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class AcademicRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    // ---- Faculties ----
    /** @return array<int, array<string, mixed>> */
    public function listFaculties(): array
    {
        return $this->pdo->query(
            'SELECT f.*, (SELECT COUNT(*) FROM class_room c WHERE c.faculty_id = f.id) AS class_count
             FROM faculty f ORDER BY f.name ASC'
        )->fetchAll();
    }

    public function facultyExists(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM faculty WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetchColumn() !== false;
    }

    public function createFaculty(string $name): int
    {
        $this->pdo->prepare('INSERT INTO faculty (name) VALUES (?)')->execute([$name]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateFaculty(int $id, string $name): void
    {
        $this->pdo->prepare('UPDATE faculty SET name = ? WHERE id = ?')->execute([$name, $id]);
    }

    // ---- Advisors ----
    /** @return array<int, array<string, mixed>> */
    public function listAdvisors(): array
    {
        return $this->pdo->query(
            'SELECT ad.*, (SELECT COUNT(*) FROM class_room c WHERE c.advisor_id = ad.id) AS class_count
             FROM advisor ad ORDER BY ad.full_name ASC'
        )->fetchAll();
    }

    public function advisorExists(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM advisor WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetchColumn() !== false;
    }

    public function createAdvisor(string $fullName): int
    {
        $this->pdo->prepare('INSERT INTO advisor (full_name) VALUES (?)')->execute([$fullName]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateAdvisor(int $id, string $fullName): void
    {
        $this->pdo->prepare('UPDATE advisor SET full_name = ? WHERE id = ?')->execute([$fullName, $id]);
    }

    // ---- Class Rooms ----
    /** @return array<int, array<string, mixed>> */
    public function listClassRooms(): array
    {
        return $this->pdo->query(
            'SELECT c.*, f.name AS faculty_name, ad.full_name AS advisor_name,
                    (SELECT COUNT(*) FROM student s WHERE s.class_room_id = c.id) AS student_count
             FROM class_room c
             INNER JOIN faculty f ON f.id = c.faculty_id
             INNER JOIN advisor ad ON ad.id = c.advisor_id
             ORDER BY c.name ASC'
        )->fetchAll();
    }

    public function classRoomExists(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM class_room WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetchColumn() !== false;
    }

    public function createClassRoom(int $facultyId, int $advisorId, string $name): int
    {
        $this->pdo->prepare('INSERT INTO class_room (faculty_id, advisor_id, name) VALUES (?, ?, ?)')
            ->execute([$facultyId, $advisorId, $name]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateClassRoom(int $id, int $facultyId, int $advisorId, string $name): void
    {
        $this->pdo->prepare('UPDATE class_room SET faculty_id = ?, advisor_id = ?, name = ? WHERE id = ?')
            ->execute([$facultyId, $advisorId, $name, $id]);
    }
}
