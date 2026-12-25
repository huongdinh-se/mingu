<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ProcedureRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /** @return array<int, array<string, mixed>> */
    public function listProcedures(string $search = '', string $type = '', bool $onlyActive = false): array
    {
        $where = [];
        $params = [];

        if ($onlyActive) {
            $where[] = "p.status = 'ACTIVE'";
        }
        if ($search !== '') {
            $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($type !== '') {
            $where[] = 'p.procedure_type = ?';
            $params[] = $type;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $this->pdo->prepare(
            "SELECT p.*, a.full_name AS publisher_name
             FROM `procedure` p
             INNER JOIN account a ON a.id = p.publisher_id
             {$whereSql}
             ORDER BY FIELD(p.status, 'ACTIVE', 'STOPPED'), p.id DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return string[] */
    public function listDistinctTypes(): array
    {
        return $this->pdo->query(
            'SELECT DISTINCT procedure_type FROM `procedure` ORDER BY procedure_type ASC'
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return array<string, mixed>|null */
    public function findProcedureById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM `procedure` WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function listRequestsByStudent(int $studentId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT pr.*, p.name AS procedure_name, p.procedure_type, p.fee,
                    i.status AS invoice_status, i.amount AS invoice_amount, i.due_date AS invoice_due_date,
                    a.full_name AS processor_name
             FROM procedure_request pr
             INNER JOIN `procedure` p ON p.id = pr.procedure_id
             LEFT JOIN invoice i ON i.id = pr.invoice_id
             LEFT JOIN account a ON a.id = pr.processor_id
             WHERE pr.student_id = ?
             ORDER BY pr.created_at DESC, pr.id DESC"
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    /**
     * Manager only sees requests that are free (invoice_id IS NULL) OR whose fee invoice is PAID
     * (or already processed/cancelled history where fee was previously paid).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listRequestsForManager(string $status = ''): array
    {
        $where = ["(pr.invoice_id IS NULL OR i.status = 'PAID' OR pr.status IN ('COMPLETED', 'REJECTED'))"];
        $params = [];

        if ($status !== '' && in_array($status, ['PENDING', 'PROCESSING', 'COMPLETED', 'REJECTED', 'CANCELLED'], true)) {
            $where[] = 'pr.status = ?';
            $params[] = $status;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->pdo->prepare(
            "SELECT pr.*, p.name AS procedure_name, p.procedure_type, p.fee,
                    s.full_name AS student_name, s.vku_email AS student_email,
                    i.status AS invoice_status, i.amount AS invoice_amount,
                    proc.full_name AS processor_name
             FROM procedure_request pr
             INNER JOIN `procedure` p ON p.id = pr.procedure_id
             INNER JOIN account s ON s.id = pr.student_id
             LEFT JOIN invoice i ON i.id = pr.invoice_id
             LEFT JOIN account proc ON proc.id = pr.processor_id
             {$whereSql}
             ORDER BY FIELD(pr.status, 'PENDING', 'PROCESSING', 'COMPLETED', 'REJECTED', 'CANCELLED'), pr.created_at ASC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
