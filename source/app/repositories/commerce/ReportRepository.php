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
        switch ($type) {
            case 'POST':
                $stmt = $this->pdo->prepare("SELECT CONCAT(COALESCE(title, ''), ' — ', LEFT(content, 120), ' [', status, ']') FROM post WHERE id = ?");
                break;
            case 'COMMENT':
                $stmt = $this->pdo->prepare('SELECT LEFT(content, 140) FROM comment WHERE id = ?');
                break;
            case 'EVENT_REVIEW':
                $stmt = $this->pdo->prepare('SELECT CONCAT(rating, "★: ", LEFT(content, 120)) FROM event_review WHERE id = ?');
                break;
            case 'MATERIAL_REVIEW':
                $stmt = $this->pdo->prepare('SELECT CONCAT(rating, "★: ", LEFT(content, 120)) FROM material_review WHERE id = ?');
                break;
            case 'PRODUCT_REVIEW':
                $stmt = $this->pdo->prepare('SELECT CONCAT(rating, "★: ", LEFT(content, 120)) FROM product_review WHERE id = ?');
                break;
            case 'PRODUCT':
                $stmt = $this->pdo->prepare("SELECT CONCAT(name, ' [', status, ']') FROM product WHERE id = ?");
                break;
            case 'LIBRARY_MATERIAL':
                $stmt = $this->pdo->prepare("SELECT CONCAT(title, ' [', status, ']') FROM library_material WHERE id = ?");
                break;
            case 'EVENT':
                $stmt = $this->pdo->prepare("SELECT CONCAT(name, ' [', status, ']') FROM `event` WHERE id = ?");
                break;
            case 'PROCEDURE':
                $stmt = $this->pdo->prepare("SELECT CONCAT(name, ' [', status, ']') FROM `procedure` WHERE id = ?");
                break;
            case 'ACCOUNT':
                $stmt = $this->pdo->prepare("SELECT CONCAT(full_name, ' (', vku_email, ') [', status, ']') FROM account WHERE id = ?");
                break;
            default:
                return 'Không xác định';
        }
        $stmt->execute([$id]);
        $val = $stmt->fetchColumn();
        if ($val !== false) {
            return (string) $val;
        }
        return '(Đối tượng đã bị xóa hoặc không tồn tại)';
    }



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
            $items = [];
            foreach ($rows as $row) {
                $items[] = [
                    'id'    => (int) $row['id'],
                    'label' => (string) $row['label'],
                ];
            }
            $out[$type] = $items;
        }
        return $out;
    }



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
