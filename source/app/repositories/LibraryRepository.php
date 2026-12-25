<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class LibraryRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /** @return array<int, array<string, mixed>> */
    public function listMaterials(string $search = '', string $category = '', string $language = '', string $type = ''): array
    {
        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(m.title LIKE ? OR m.author LIKE ? OR m.isbn LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($category !== '') {
            $where[] = 'm.category = ?';
            $params[] = $category;
        }
        if ($language !== '') {
            $where[] = 'm.language = ?';
            $params[] = $language;
        }
        if ($type === 'print') {
            $where[] = 'pm.id IS NOT NULL';
        } elseif ($type === 'electronic') {
            $where[] = 'em.id IS NOT NULL';
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $this->pdo->prepare(
            "SELECT m.*,
                    pm.shelf_location, pm.available_copies, pm.`condition` AS print_condition,
                    em.file_url, em.access_type,
                    CASE WHEN pm.id IS NOT NULL THEN 'print' ELSE 'electronic' END AS material_type,
                    (SELECT ROUND(AVG(r.rating), 1) FROM material_review r WHERE r.material_id = m.id) AS avg_rating,
                    (SELECT COUNT(*) FROM material_review r WHERE r.material_id = m.id) AS review_count
             FROM library_material m
             LEFT JOIN print_material pm ON pm.id = m.id
             LEFT JOIN electronic_material em ON em.id = m.id
             {$whereSql}
             ORDER BY FIELD(m.status, 'AVAILABLE', 'UNAVAILABLE'), m.id DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT m.*,
                    pm.shelf_location, pm.available_copies, pm.`condition` AS print_condition,
                    em.file_url, em.access_type,
                    CASE WHEN pm.id IS NOT NULL THEN 'print' ELSE 'electronic' END AS material_type
             FROM library_material m
             LEFT JOIN print_material pm ON pm.id = m.id
             LEFT JOIN electronic_material em ON em.id = m.id
             WHERE m.id = ?
             LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function listReviews(int $materialId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, a.full_name AS student_name
             FROM material_review r
             INNER JOIN account a ON a.id = r.student_id
             WHERE r.material_id = ?
             ORDER BY r.id DESC'
        );
        $stmt->execute([$materialId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listBorrowSlipsByStudent(int $studentId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT bs.*, rs.invoice_id AS fine_invoice_id, i.amount AS fine_amount, i.status AS fine_status
             FROM borrow_slip bs
             LEFT JOIN return_slip rs ON rs.borrow_slip_id = bs.id
             LEFT JOIN invoice i ON i.id = rs.invoice_id
             WHERE bs.student_id = ?
             ORDER BY bs.created_at DESC, bs.id DESC"
        );
        $stmt->execute([$studentId]);
        $slips = $stmt->fetchAll();
        foreach ($slips as &$slip) {
            $slip['items'] = $this->listBorrowSlipItems((int) $slip['id']);
        }
        return $slips;
    }

    /** @return array<int, array<string, mixed>> */
    public function listBorrowSlipsForManager(): array
    {
        $slips = $this->pdo->query(
            "SELECT bs.*, a.full_name AS student_name, a.vku_email AS student_email,
                    rs.invoice_id AS fine_invoice_id, i.amount AS fine_amount, i.status AS fine_status
             FROM borrow_slip bs
             INNER JOIN account a ON a.id = bs.student_id
             LEFT JOIN return_slip rs ON rs.borrow_slip_id = bs.id
             LEFT JOIN invoice i ON i.id = rs.invoice_id
             ORDER BY FIELD(bs.status, 'OVERDUE', 'PENDING', 'BORROWING', 'RETURNED', 'CANCELLED'), bs.created_at DESC"
        )->fetchAll();
        foreach ($slips as &$slip) {
            $slip['items'] = $this->listBorrowSlipItems((int) $slip['id']);
        }
        return $slips;
    }

    /** @return array<int, array<string, mixed>> */
    public function listBorrowSlipItems(int $slipId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT bsi.*, m.title, pm.shelf_location, pm.`condition` AS current_condition
             FROM borrow_slip_item bsi
             INNER JOIN print_material pm ON pm.id = bsi.print_material_id
             INNER JOIN library_material m ON m.id = pm.id
             WHERE bsi.borrow_slip_id = ?'
        );
        $stmt->execute([$slipId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listEbookRequestsByStudent(int $studentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT er.*, m.title, em.file_url
             FROM electronic_borrow_request er
             INNER JOIN electronic_material em ON em.id = er.electronic_material_id
             INNER JOIN library_material m ON m.id = em.id
             WHERE er.student_id = ?
             ORDER BY er.created_at DESC'
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listEbookRequestsForManager(): array
    {
        return $this->pdo->query(
            "SELECT er.*, m.title, a.full_name AS student_name, a.vku_email AS student_email
             FROM electronic_borrow_request er
             INNER JOIN library_material m ON m.id = er.electronic_material_id
             INNER JOIN account a ON a.id = er.student_id
             ORDER BY FIELD(er.status, 'PENDING', 'BORROWING', 'RETURNED', 'REJECTED', 'EXPIRED'), er.created_at DESC"
        )->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listContributionsByStudent(int $studentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM material_contribution WHERE student_id = ? ORDER BY id DESC'
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listContributionsForManager(): array
    {
        return $this->pdo->query(
            "SELECT mc.*, a.full_name AS student_name, a.vku_email AS student_email
             FROM material_contribution mc
             INNER JOIN account a ON a.id = mc.student_id
             ORDER BY FIELD(mc.status, 'PENDING', 'APPROVED', 'REJECTED'), mc.id DESC"
        )->fetchAll();
    }

    public function hasActiveEbookAccess(int $studentId, int $materialId): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT 1 FROM electronic_borrow_request
             WHERE student_id = ? AND electronic_material_id = ?
               AND status = 'BORROWING'
               AND approved_at IS NOT NULL
               AND DATE_ADD(approved_at, INTERVAL borrow_days DAY) >= NOW()
             LIMIT 1"
        );
        $stmt->execute([$studentId, $materialId]);
        return $stmt->fetchColumn() !== false;
    }

    /** @return array<int, array<string, mixed>> */
    public function listAvailablePrintBooks(): array
    {
        return $this->pdo->query(
            "SELECT m.id, m.title, m.author, pm.shelf_location, pm.available_copies
             FROM library_material m
             INNER JOIN print_material pm ON pm.id = m.id
             WHERE m.status = 'AVAILABLE' AND pm.available_copies > 0
             ORDER BY m.title ASC"
        )->fetchAll();
    }
}
