<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class AccountRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * Find account by VKU email along with role & profile details.
     *
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $sql = 'SELECT a.*,
                       s.class_room_id, s.study_status,
                       c.name AS class_name,
                       f.name AS faculty_name,
                       ad.full_name AS advisor_name,
                       m.managed_field,
                       CASE
                           WHEN adm.id IS NOT NULL THEN "ADMIN"
                           WHEN m.id IS NOT NULL THEN "MANAGER"
                           WHEN s.id IS NOT NULL THEN "STUDENT"
                           ELSE "UNKNOWN"
                       END AS role
                FROM account a
                LEFT JOIN student s ON s.id = a.id
                LEFT JOIN class_room c ON c.id = s.class_room_id
                LEFT JOIN faculty f ON f.id = c.faculty_id
                LEFT JOIN advisor ad ON ad.id = c.advisor_id
                LEFT JOIN manager m ON m.id = a.id
                LEFT JOIN administrator adm ON adm.id = a.id
                WHERE a.vku_email = ?
                LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Find account by ID along with role & academic info.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $sql = 'SELECT a.*,
                       s.class_room_id, s.study_status,
                       c.name AS class_name,
                       f.name AS faculty_name,
                       ad.full_name AS advisor_name,
                       m.managed_field,
                       CASE
                           WHEN adm.id IS NOT NULL THEN "ADMIN"
                           WHEN m.id IS NOT NULL THEN "MANAGER"
                           WHEN s.id IS NOT NULL THEN "STUDENT"
                           ELSE "UNKNOWN"
                       END AS role
                FROM account a
                LEFT JOIN student s ON s.id = a.id
                LEFT JOIN class_room c ON c.id = s.class_room_id
                LEFT JOIN faculty f ON f.id = c.faculty_id
                LEFT JOIN advisor ad ON ad.id = c.advisor_id
                LEFT JOIN manager m ON m.id = a.id
                LEFT JOIN administrator adm ON adm.id = a.id
                WHERE a.id = ?
                LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->pdo->prepare('SELECT 1 FROM account WHERE vku_email = ? AND id <> ? LIMIT 1');
            $stmt->execute([$email, $excludeId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT 1 FROM account WHERE vku_email = ? LIMIT 1');
            $stmt->execute([$email]);
        }
        return $stmt->fetchColumn() !== false;
    }

    public function citizenIdExists(string $citizenId, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->pdo->prepare('SELECT 1 FROM account WHERE citizen_id = ? AND id <> ? LIMIT 1');
            $stmt->execute([$citizenId, $excludeId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT 1 FROM account WHERE citizen_id = ? LIMIT 1');
            $stmt->execute([$citizenId]);
        }
        return $stmt->fetchColumn() !== false;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insertAccount(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO account (full_name, vku_email, password_hash, status)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['full_name'],
            $data['vku_email'],
            $data['password_hash'],
            $data['status'] ?? 'ACTIVE',
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function insertStudent(int $accountId, int $classRoomId, string $studyStatus = 'STUDYING'): void
    {
        $this->pdo->prepare(
            'INSERT INTO student (id, class_room_id, study_status) VALUES (?, ?, ?)'
        )->execute([$accountId, $classRoomId, $studyStatus]);

        $this->pdo->prepare(
            'INSERT INTO wallet (student_id, balance) VALUES (?, 0.00)'
        )->execute([$accountId]);

        $this->pdo->prepare(
            'INSERT INTO cart (student_id) VALUES (?)'
        )->execute([$accountId]);
    }

    public function insertManager(int $accountId, string $managedField): void
    {
        $this->pdo->prepare(
            'INSERT INTO manager (id, managed_field) VALUES (?, ?)'
        )->execute([$accountId, $managedField]);
    }

    /**
     * @param array<string, mixed> $fields
     */
    public function updateProfile(int $id, array $fields): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE account
             SET full_name = ?,
                 date_of_birth = ?,
                 gender = ?,
                 citizen_id = ?,
                 phone_number = ?,
                 personal_email = ?,
                 permanent_address = ?,
                 current_address = ?,
                 avatar_url = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $fields['full_name'],
            $fields['date_of_birth'],
            $fields['gender'],
            $fields['citizen_id'],
            $fields['phone_number'],
            $fields['personal_email'],
            $fields['permanent_address'],
            $fields['current_address'],
            $fields['avatar_url'],
            $id,
        ]);
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $this->pdo->prepare('UPDATE account SET password_hash = ? WHERE id = ?')
            ->execute([$passwordHash, $id]);
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->pdo->prepare('UPDATE account SET status = ? WHERE id = ?')
            ->execute([$status, $id]);
    }

    public function updateStudentAcademic(int $studentId, int $classRoomId, string $studyStatus): void
    {
        $this->pdo->prepare(
            'UPDATE student SET class_room_id = ?, study_status = ? WHERE id = ?'
        )->execute([$classRoomId, $studyStatus, $studentId]);
    }

    /**
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public function paginateAccounts(string $search, string $role, string $status, int $page, int $perPage = 20): array
    {
        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(a.full_name LIKE ? OR a.vku_email LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($status !== '' && in_array($status, ['ACTIVE', 'LOCKED'], true)) {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }
        if ($role === 'STUDENT') {
            $where[] = 's.id IS NOT NULL';
        } elseif ($role === 'MANAGER') {
            $where[] = 'm.id IS NOT NULL';
        } elseif ($role === 'ADMIN') {
            $where[] = 'adm.id IS NOT NULL';
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countSql = "SELECT COUNT(*)
                     FROM account a
                     LEFT JOIN student s ON s.id = a.id
                     LEFT JOIN manager m ON m.id = a.id
                     LEFT JOIN administrator adm ON adm.id = a.id
                     {$whereSql}";
        $cStmt = $this->pdo->prepare($countSql);
        $cStmt->execute($params);
        $total = (int) $cStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $dataSql = "SELECT a.id, a.full_name, a.vku_email, a.phone_number, a.status,
                           s.study_status, c.name AS class_name,
                           m.managed_field,
                           CASE
                               WHEN adm.id IS NOT NULL THEN 'ADMIN'
                               WHEN m.id IS NOT NULL THEN 'MANAGER'
                               WHEN s.id IS NOT NULL THEN 'STUDENT'
                               ELSE 'UNKNOWN'
                           END AS role
                    FROM account a
                    LEFT JOIN student s ON s.id = a.id
                    LEFT JOIN class_room c ON c.id = s.class_room_id
                    LEFT JOIN manager m ON m.id = a.id
                    LEFT JOIN administrator adm ON adm.id = a.id
                    {$whereSql}
                    ORDER BY a.id DESC
                    LIMIT {$perPage} OFFSET {$offset}";
        $dStmt = $this->pdo->prepare($dataSql);
        $dStmt->execute($params);

        return [
            'rows'  => $dStmt->fetchAll(),
            'total' => $total,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listStudents(string $search = '', ?int $classId = null, string $studyStatus = ''): array
    {
        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(a.full_name LIKE ? OR a.vku_email LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($classId !== null && $classId > 0) {
            $where[] = 's.class_room_id = ?';
            $params[] = $classId;
        }
        if ($studyStatus !== '' && in_array($studyStatus, ['STUDYING', 'DEFERRED', 'DROPPED', 'GRADUATED'], true)) {
            $where[] = 's.study_status = ?';
            $params[] = $studyStatus;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $sql = "SELECT a.id, a.full_name, a.vku_email, a.status AS account_status,
                       s.class_room_id, s.study_status,
                       c.name AS class_name, f.name AS faculty_name
                FROM student s
                INNER JOIN account a ON a.id = s.id
                INNER JOIN class_room c ON c.id = s.class_room_id
                INNER JOIN faculty f ON f.id = c.faculty_id
                {$whereSql}
                ORDER BY a.full_name ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
