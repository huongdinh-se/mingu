<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class MarketRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /** @return array<int, array<string, mixed>> */
    public function listProducts(string $search = '', string $category = '', string $condition = ''): array
    {
        $where = ["p.status <> 'HIDDEN'"];
        $params = [];
        if ($search !== '') {
            $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($category !== '') {
            $where[] = 'p.category = ?';
            $params[] = $category;
        }
        if ($condition !== '') {
            $where[] = 'p.`condition` = ?';
            $params[] = $condition;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $this->pdo->prepare(
            "SELECT p.*, a.full_name AS seller_name,
                    (SELECT ROUND(AVG(r.rating), 1) FROM product_review r WHERE r.product_id = p.id) AS avg_rating,
                    (SELECT COUNT(*) FROM product_review r WHERE r.product_id = p.id) AS review_count
             FROM product p
             INNER JOIN account a ON a.id = p.seller_id
             {$whereSql}
             ORDER BY FIELD(p.status, 'IN_STOCK', 'OUT_OF_STOCK'), p.id DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listProductsBySeller(int $sellerId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM product WHERE seller_id = ? ORDER BY id DESC');
        $stmt->execute([$sellerId]);
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findProduct(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, a.full_name AS seller_name FROM product p INNER JOIN account a ON a.id = p.seller_id WHERE p.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function listCartItems(int $studentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ci.*, p.name, p.price, p.quantity AS stock, p.`condition`, p.image_url, p.status AS product_status,
                    p.seller_id, a.full_name AS seller_name
             FROM cart c
             INNER JOIN cart_item ci ON ci.cart_id = c.id
             INNER JOIN product p ON p.id = ci.product_id
             INNER JOIN account a ON a.id = p.seller_id
             WHERE c.student_id = ?
             ORDER BY a.full_name ASC, ci.id ASC'
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listBuyerOrderItems(int $buyerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT oi.*, po.created_at AS ordered_at, p.name AS product_name, p.image_url,
                    s.full_name AS seller_name,
                    eh.status AS escrow_status,
                    ocr.status AS cancel_req_status,
                    d.id AS dispute_id, d.status AS dispute_status, d.resolution AS dispute_resolution, d.resolution_reason AS dispute_resolution_reason,
                    pr.id AS review_id
             FROM order_item oi
             INNER JOIN purchase_order po ON po.id = oi.purchase_order_id
             INNER JOIN product p ON p.id = oi.product_id
             INNER JOIN account s ON s.id = oi.seller_id
             LEFT JOIN escrow_hold eh ON eh.order_item_id = oi.id
             LEFT JOIN order_cancel_request ocr ON ocr.order_item_id = oi.id AND ocr.status = "PENDING"
             LEFT JOIN dispute d ON d.order_item_id = oi.id
             LEFT JOIN product_review pr ON pr.order_item_id = oi.id
             WHERE po.buyer_id = ?
             ORDER BY oi.id DESC'
        );
        $stmt->execute([$buyerId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function listSellerOrderItems(int $sellerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT oi.*, po.created_at AS ordered_at, po.buyer_id, p.name AS product_name,
                    b.full_name AS buyer_name,
                    ocr.id AS cancel_req_id, ocr.status AS cancel_req_status,
                    d.id AS dispute_id, d.reason AS dispute_reason, d.status AS dispute_status, d.resolution AS dispute_resolution
             FROM order_item oi
             INNER JOIN purchase_order po ON po.id = oi.purchase_order_id
             INNER JOIN product p ON p.id = oi.product_id
             INNER JOIN account b ON b.id = po.buyer_id
             LEFT JOIN order_cancel_request ocr ON ocr.order_item_id = oi.id AND ocr.status = "PENDING"
             LEFT JOIN dispute d ON d.order_item_id = oi.id
             WHERE oi.seller_id = ?
             ORDER BY FIELD(oi.status, "DISPUTED", "PENDING", "CONFIRMED", "SHIPPING", "DELIVERED", "RESOLVED", "COMPLETED", "CANCELLED"), oi.id DESC'
        );
        $stmt->execute([$sellerId]);
        return $stmt->fetchAll();
    }

    /**
     * Oldest disputes first per Table 2.8.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listDisputesForManager(): array
    {
        return $this->pdo->query(
            "SELECT d.*, oi.quantity, oi.unit_price, oi.status AS order_item_status,
                    p.name AS product_name,
                    po.buyer_id, b.full_name AS buyer_name,
                    oi.seller_id, s.full_name AS seller_name,
                    eh.amount AS escrow_amount, eh.status AS escrow_status
             FROM dispute d
             INNER JOIN order_item oi ON oi.id = d.order_item_id
             INNER JOIN purchase_order po ON po.id = oi.purchase_order_id
             INNER JOIN product p ON p.id = oi.product_id
             INNER JOIN account b ON b.id = po.buyer_id
             INNER JOIN account s ON s.id = oi.seller_id
             LEFT JOIN escrow_hold eh ON eh.order_item_id = oi.id
             ORDER BY FIELD(d.status, 'OPEN', 'RESOLVED'), d.created_at ASC, d.id ASC"
        )->fetchAll();
    }
}
