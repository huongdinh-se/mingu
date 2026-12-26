<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ReportRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /** @return array<int, array<string, mixed>> */
    public function listByReporter(int $reporterId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, h.full_name AS handler_name
             FROM report r
             LEFT JOIN account h ON h.id = r.handler_id
             WHERE r.reporter_id = ?
             ORDER BY r.created_at DESC, r.id DESC'
        );
        $stmt->execute([$reporterId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listForAdmin(string $status = '', string $field = ''): array
    {
        $where = [];
        $params = [];
        if ($status !== '' && in_array($status, ['PENDING', 'APPROVED', 'REJECTED', 'CANCELLED'], true)) {
            $where[] = 'r.status = ?';
            $params[] = $status;
        }
        if ($field !== '') {
            $where[] = 'r.field = ?';
            $params[] = $field;
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->pdo->prepare(
            "SELECT r.*,
                    rep.full_name AS reporter_name, rep.vku_email AS reporter_email,
                    h.full_name AS handler_name
             FROM report r
             INNER JOIN account rep ON rep.id = r.reporter_id
             LEFT JOIN account h ON h.id = r.handler_id
             {$whereSql}
             ORDER BY FIELD(r.status, 'PENDING', 'APPROVED', 'REJECTED', 'CANCELLED'), r.created_at ASC, r.id ASC"
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['target_preview'] = $this->fetchTargetPreview((string) $row['reported_type'], (int) $row['reported_id']);
        }
        return $rows;
    }

    public function fetchTargetPreview(string $type, int $id): string
    {
        $stmt = match ($type) {
            'POST'             => $this->pdo->prepare("SELECT CONCAT(COALESCE(title, ''), ' — ', LEFT(content, 120), ' [', status, ']') FROM post WHERE id = ?"),
            'COMMENT'          => $this->pdo->prepare('SELECT LEFT(content, 140) FROM comment WHERE id = ?'),
            'EVENT_REVIEW'     => $this->pdo->prepare('SELECT CONCAT(rating, "★: ", LEFT(content, 120)) FROM event_review WHERE id = ?'),
            'MATERIAL_REVIEW'  => $this->pdo->prepare('SELECT CONCAT(rating, "★: ", LEFT(content, 120)) FROM material_review WHERE id = ?'),
            'PRODUCT_REVIEW'   => $this->pdo->prepare('SELECT CONCAT(rating, "★: ", LEFT(content, 120)) FROM product_review WHERE id = ?'),
            'PRODUCT'          => $this->pdo->prepare("SELECT CONCAT(name, ' [', status, ']') FROM product WHERE id = ?"),
            'LIBRARY_MATERIAL' => $this->pdo->prepare("SELECT CONCAT(title, ' [', status, ']') FROM library_material WHERE id = ?"),
            'EVENT'            => $this->pdo->prepare("SELECT CONCAT(name, ' [', status, ']') FROM `event` WHERE id = ?"),
            'PROCEDURE'        => $this->pdo->prepare("SELECT CONCAT(name, ' [', status, ']') FROM `procedure` WHERE id = ?"),
            'ACCOUNT'          => $this->pdo->prepare("SELECT CONCAT(full_name, ' (', vku_email, ') [', status, ']') FROM account WHERE id = ?"),
            default            => null,
        };
        if ($stmt === null) {
            return 'Không xác định';
        }
        $stmt->execute([$id]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (string) $val : '(Đối tượng đã bị xóa hoặc không tồn tại)';
    }

    /**
     * Fetch safe selectable options for each reportable target type so users do not have to guess raw DB IDs.
     *
     * @return array<string, array<int, array{id: int, label: string}>>
     */
    public function listReportableTargets(): array
    {
        $queries = [
            'POST'             => "SELECT id, CONCAT('#', id, ' — ', COALESCE(NULLIF(title, ''), LEFT(content, 55))) AS label FROM post WHERE status != 'DELETED' ORDER BY id DESC LIMIT 30",
            'COMMENT'          => "SELECT id, CONCAT('#', id, ' — ', LEFT(content, 55)) AS label FROM comment ORDER BY id DESC LIMIT 30",
            'EVENT_REVIEW'     => "SELECT id, CONCAT('#', id, ' — ', rating, '★: ', LEFT(content, 45)) AS label FROM event_review ORDER BY id DESC LIMIT 30",
            'MATERIAL_REVIEW'  => "SELECT id, CONCAT('#', id, ' — ', rating, '★: ', LEFT(content, 45)) AS label FROM material_review ORDER BY id DESC LIMIT 30",
            'PRODUCT_REVIEW'   => "SELECT id, CONCAT('#', id, ' — ', rating, '★: ', LEFT(content, 45)) AS label FROM product_review ORDER BY id DESC LIMIT 30",
            'PRODUCT'          => "SELECT id, CONCAT('#', id, ' — ', name) AS label FROM product ORDER BY id DESC LIMIT 30",
            'LIBRARY_MATERIAL' => "SELECT id, CONCAT('#', id, ' — ', title) AS label FROM library_material ORDER BY id DESC LIMIT 30",
            'EVENT'            => "SELECT id, CONCAT('#', id, ' — ', name) AS label FROM `event` ORDER BY id DESC LIMIT 30",
            'PROCEDURE'        => "SELECT id, CONCAT('#', id, ' — ', name) AS label FROM `procedure` ORDER BY id DESC LIMIT 30",
            'ACCOUNT'          => "SELECT id, CONCAT('#', id, ' — ', full_name) AS label FROM account WHERE status = 'ACTIVE' ORDER BY id ASC LIMIT 30",
        ];

        $out = [];
        foreach ($queries as $type => $sql) {
            $rows = $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
            $out[$type] = array_map(static fn(array $r): array => [
                'id'    => (int) $r['id'],
                'label' => (string) $r['label'],
            ], $rows);
        }
        return $out;
    }

    /** @return array<int, array<string, mixed>> */
    public function summaryPendingByFieldAndType(): array
    {
        return $this->pdo->query(
            "SELECT field, reported_type, COUNT(*) AS cnt
             FROM report
             WHERE status = 'PENDING'
             GROUP BY field, reported_type
             ORDER BY cnt DESC"
        )->fetchAll();
    }
}
