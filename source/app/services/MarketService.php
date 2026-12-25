<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\FinanceRepository;
use App\Repositories\MarketRepository;
use App\Repositories\TaskRepository;
use PDO;

final class MarketService
{
    public const CATEGORIES = [
        'ELECTRONICS', 'COMPONENT', 'BOOK', 'STUDY', 'HOUSEHOLD', 'FURNITURE',
        'FASHION', 'VEHICLE', 'ENTERTAINMENT', 'EVENT', 'PROP', 'SOUVENIR', 'OTHER',
    ];
    public const CONDITIONS = ['NEW', 'USED', 'DAMAGED'];

    private PDO $pdo;
    private MarketRepository $repo;
    private FinanceRepository $financeRepo;
    private TaskRepository $tasks;
    private NotificationService $notifications;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->repo = new MarketRepository($this->pdo);
        $this->financeRepo = new FinanceRepository($this->pdo);
        $this->tasks = new TaskRepository($this->pdo);
        $this->notifications = new NotificationService($this->pdo);
    }

    // =========================================================================
    // UC-59: PRODUCTS
    // =========================================================================

    /** @param array<string, mixed> $input @return array{ok: bool, error?: string, id?: int} */
    public function createProduct(int $sellerId, array $input, ?string $imageUrl = null): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $category = (string) ($input['category'] ?? 'OTHER');
        $condition = (string) ($input['condition'] ?? 'USED');
        $price = (float) ($input['price'] ?? 0);
        $qty = max(0, (int) ($input['quantity'] ?? 0));
        $delivery = trim((string) ($input['delivery_method'] ?? 'Giao trực tiếp'));
        $pickup = trim((string) ($input['pickup_address'] ?? ''));
        $desc = trim((string) ($input['description'] ?? ''));

        if ($name === '' || $desc === '' || $price < 0) {
            return ['ok' => false, 'error' => 'Vui lòng nhập đầy đủ thông tin sản phẩm hợp lệ.'];
        }
        $status = $qty > 0 ? 'IN_STOCK' : 'OUT_OF_STOCK';

        $this->pdo->prepare(
            'INSERT INTO product (seller_id, category, name, image_url, description, `condition`, price, quantity, delivery_method, pickup_address, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $sellerId,
            in_array($category, self::CATEGORIES, true) ? $category : 'OTHER',
            $name, $imageUrl, $desc,
            in_array($condition, self::CONDITIONS, true) ? $condition : 'USED',
            $price, $qty, $delivery,
            $pickup !== '' ? $pickup : null,
            $status,
        ]);
        return ['ok' => true, 'id' => (int) $this->pdo->lastInsertId()];
    }

    /** @return array{ok: bool, error?: string} */
    public function toggleProductHidden(int $productId, int $sellerId): array
    {
        $stmt = $this->pdo->prepare('SELECT seller_id, status, quantity FROM product WHERE id = ? LIMIT 1');
        $stmt->execute([$productId]);
        $p = $stmt->fetch();
        if ($p === false || (int) $p['seller_id'] !== $sellerId) {
            return ['ok' => false, 'error' => 'Không tìm thấy sản phẩm của bạn.'];
        }
        $newStatus = $p['status'] === 'HIDDEN' ? ((int) $p['quantity'] > 0 ? 'IN_STOCK' : 'OUT_OF_STOCK') : 'HIDDEN';
        $this->pdo->prepare('UPDATE product SET status = ? WHERE id = ?')->execute([$newStatus, $productId]);
        return ['ok' => true];
    }

    // =========================================================================
    // UC-61 & UC-62: CART & CHECKOUT (escrow hold per order_item!)
    // =========================================================================

    /** @return array{ok: bool, error?: string} */
    public function addToCart(int $studentId, int $productId, int $qty): array
    {
        if ($qty <= 0) {
            return ['ok' => false, 'error' => 'Số lượng phải lớn hơn 0.'];
        }
        $prod = $this->repo->findProduct($productId);
        if ($prod === null || $prod['status'] !== 'IN_STOCK') {
            return ['ok' => false, 'error' => 'Sản phẩm không còn hàng hoặc đã ẩn.'];
        }
        // CN-37: Cannot buy own product
        if ((int) $prod['seller_id'] === $studentId) {
            return ['ok' => false, 'error' => 'Bạn không thể mua sản phẩm của chính mình.'];
        }
        if ($qty > (int) $prod['quantity']) {
            return ['ok' => false, 'error' => 'Số lượng vượt quá tồn kho hiện có.'];
        }

        $cartStmt = $this->pdo->prepare('SELECT id FROM cart WHERE student_id = ? LIMIT 1');
        $cartStmt->execute([$studentId]);
        $cartId = $cartStmt->fetchColumn();
        if ($cartId === false) {
            $this->pdo->prepare('INSERT INTO cart (student_id) VALUES (?)')->execute([$studentId]);
            $cartId = (int) $this->pdo->lastInsertId();
        }

        $exStmt = $this->pdo->prepare('SELECT id, quantity FROM cart_item WHERE cart_id = ? AND product_id = ? LIMIT 1');
        $exStmt->execute([(int) $cartId, $productId]);
        $ex = $exStmt->fetch();
        if ($ex !== false) {
            $newQty = min((int) $prod['quantity'], (int) $ex['quantity'] + $qty);
            $this->pdo->prepare('UPDATE cart_item SET quantity = ? WHERE id = ?')->execute([$newQty, (int) $ex['id']]);
        } else {
            $this->pdo->prepare('INSERT INTO cart_item (cart_id, product_id, quantity) VALUES (?, ?, ?)')->execute([(int) $cartId, $productId, $qty]);
        }
        return ['ok' => true];
    }

    public function removeFromCart(int $studentId, int $cartItemId): void
    {
        $this->pdo->prepare(
            'DELETE ci FROM cart_item ci INNER JOIN cart c ON c.id = ci.cart_id WHERE ci.id = ? AND c.student_id = ?'
        )->execute([$cartItemId, $studentId]);
    }

    /**
     * CN-38: Checkout cart -> deduct buyer wallet, create purchase_order + per-seller order_items + HELD escrow + decrement stock.
     *
     * @return array{ok: bool, error?: string, order_id?: int}
     */
    public function checkout(int $buyerId): array
    {
        $this->pdo->beginTransaction();
        try {
            $items = $this->repo->listCartItems($buyerId);
            if (empty($items)) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Giỏ hàng đang trống.'];
            }

            $total = 0.0;
            $lockedItems = [];
            foreach ($items as $it) {
                $pStmt = $this->pdo->prepare('SELECT * FROM product WHERE id = ? FOR UPDATE');
                $pStmt->execute([(int) $it['product_id']]);
                $prod = $pStmt->fetch();
                if ($prod === false || $prod['status'] !== 'IN_STOCK') {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => "Sản phẩm \"{$it['name']}\" không còn khả dụng."];
                }
                if ((int) $prod['seller_id'] === $buyerId) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Không thể mua sản phẩm của chính mình.'];
                }
                $qty = (int) $it['quantity'];
                if ((int) $prod['quantity'] < $qty) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => "Sản phẩm \"{$prod['name']}\" không đủ số lượng."];
                }
                $lineTotal = (float) $prod['price'] * $qty;
                $total += $lineTotal;
                $lockedItems[] = ['product' => $prod, 'qty' => $qty, 'line_total' => $lineTotal];
            }

            $wallet = $this->financeRepo->findWalletByStudentForUpdate($buyerId);
            if ($wallet === null || (float) $wallet['balance'] < $total) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Ví không đủ số dư để đặt hàng.'];
            }

            $this->pdo->prepare('INSERT INTO purchase_order (buyer_id, total_amount, created_at) VALUES (?, ?, NOW())')
                ->execute([$buyerId, $total]);
            $orderId = (int) $this->pdo->lastInsertId();

            // Deduct wallet once for the total order
            $this->pdo->prepare('UPDATE wallet SET balance = balance - ? WHERE id = ?')->execute([$total, (int) $wallet['id']]);

            foreach ($lockedItems as $li) {
                $prod = $li['product'];
                $qty = $li['qty'];
                $lineTotal = $li['line_total'];

                $this->pdo->prepare(
                    "INSERT INTO order_item (purchase_order_id, product_id, seller_id, quantity, unit_price, status, status_changed_at)
                     VALUES (?, ?, ?, ?, ?, 'PENDING', NOW())"
                )->execute([$orderId, (int) $prod['id'], (int) $prod['seller_id'], $qty, (float) $prod['price']]);
                $oiId = (int) $this->pdo->lastInsertId();

                // Escrow hold per order_item
                $this->pdo->prepare(
                    "INSERT INTO escrow_hold (order_item_id, amount, status, created_at) VALUES (?, ?, 'HELD', NOW())"
                )->execute([$oiId, $lineTotal]);
                $ehId = (int) $this->pdo->lastInsertId();

                $this->pdo->prepare(
                    "INSERT INTO wallet_transaction (wallet_id, escrow_hold_id, transaction_type, amount, created_at)
                     VALUES (?, ?, 'ORDER_HOLD', ?, NOW())"
                )->execute([(int) $wallet['id'], $ehId, $lineTotal]);

                // Decrement stock
                $newQty = (int) $prod['quantity'] - $qty;
                $newStatus = $newQty > 0 ? 'IN_STOCK' : 'OUT_OF_STOCK';
                $this->pdo->prepare('UPDATE product SET quantity = ?, status = ? WHERE id = ?')
                    ->execute([$newQty, $newStatus, (int) $prod['id']]);

                $this->notifications->send((int) $prod['seller_id'], "Bạn có đơn hàng mới #{$oiId} cho sản phẩm \"{$prod['name']}\" (SL: {$qty}). Vui lòng duyệt trong 2 ngày.");
            }

            // Clear cart
            $this->pdo->prepare('DELETE ci FROM cart_item ci INNER JOIN cart c ON c.id = ci.cart_id WHERE c.student_id = ?')
                ->execute([$buyerId]);

            $this->pdo->commit();
            return ['ok' => true, 'order_id' => $orderId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    // =========================================================================
    // UC-60, UC-63, UC-64: ORDER LIFECYCLE, CANCEL & ESCROW
    // =========================================================================

    /** @return array{ok: bool, error?: string} */
    public function sellerAction(int $orderItemId, int $sellerId, string $action): array
    {
        $this->pdo->beginTransaction();
        try {
            $oi = $this->lockOrderItem($orderItemId);
            if ($oi === null || (int) $oi['seller_id'] !== $sellerId) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy chi tiết đơn hàng của bạn.'];
            }

            if ($action === 'confirm' && $oi['status'] === 'PENDING') {
                $this->pdo->prepare("UPDATE order_item SET status = 'CONFIRMED', status_changed_at = NOW() WHERE id = ?")->execute([$orderItemId]);
                $this->notifications->send((int) $oi['buyer_id'], "Đơn hàng #{$orderItemId} đã được người bán xác nhận.");
            } elseif ($action === 'reject' && $oi['status'] === 'PENDING') {
                $this->cancelAndRefundOrderItem($oi, 'Người bán từ chối đơn hàng.');
            } elseif ($action === 'ship' && $oi['status'] === 'CONFIRMED') {
                // Any pending cancel request becomes VOIDED (Fig. 2.26)
                $this->pdo->prepare("UPDATE order_cancel_request SET status = 'VOIDED' WHERE order_item_id = ? AND status = 'PENDING'")
                    ->execute([$orderItemId]);
                $this->pdo->prepare("UPDATE order_item SET status = 'SHIPPING', status_changed_at = NOW() WHERE id = ?")->execute([$orderItemId]);
                $this->notifications->send((int) $oi['buyer_id'], "Đơn hàng #{$orderItemId} đang được giao.");
            } elseif ($action === 'deliver' && $oi['status'] === 'SHIPPING') {
                $this->pdo->prepare("UPDATE order_item SET status = 'DELIVERED', status_changed_at = NOW() WHERE id = ?")->execute([$orderItemId]);
                $this->notifications->send((int) $oi['buyer_id'], "Đơn hàng #{$orderItemId} đã giao. Vui lòng xác nhận đã nhận (tự động hoàn thành sau 7 ngày).");
            } else {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Thao tác không hợp lệ với trạng thái hiện tại.'];
            }

            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /** @return array{ok: bool, error?: string} */
    public function buyerCancel(int $orderItemId, int $buyerId): array
    {
        $this->pdo->beginTransaction();
        try {
            $oi = $this->lockOrderItem($orderItemId);
            if ($oi === null || (int) $oi['buyer_id'] !== $buyerId) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy đơn hàng.'];
            }
            if ($oi['status'] === 'PENDING') {
                $this->cancelAndRefundOrderItem($oi, 'Người mua đã hủy đơn hàng.');
                $this->pdo->commit();
                return ['ok' => true];
            }
            if ($oi['status'] === 'CONFIRMED') {
                $exists = $this->pdo->prepare("SELECT 1 FROM order_cancel_request WHERE order_item_id = ? AND status = 'PENDING' LIMIT 1");
                $exists->execute([$orderItemId]);
                if ($exists->fetchColumn() !== false) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Bạn đã gửi yêu cầu hủy trước đó.'];
                }
                $this->pdo->prepare("INSERT INTO order_cancel_request (order_item_id, status, created_at) VALUES (?, 'PENDING', NOW())")
                    ->execute([$orderItemId]);
                $this->notifications->send((int) $oi['seller_id'], "Người mua yêu cầu hủy đơn hàng #{$orderItemId}.");
                $this->pdo->commit();
                return ['ok' => true];
            }
            $this->pdo->rollBack();
            return ['ok' => false, 'error' => 'Không thể hủy đơn hàng khi đang giao hoặc đã giao.'];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /** @return array{ok: bool, error?: string} */
    public function respondCancelRequest(int $cancelReqId, int $sellerId, bool $approve): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT ocr.*, oi.seller_id FROM order_cancel_request ocr INNER JOIN order_item oi ON oi.id = ocr.order_item_id WHERE ocr.id = ? FOR UPDATE'
            );
            $stmt->execute([$cancelReqId]);
            $ocr = $stmt->fetch();
            if ($ocr === false || (int) $ocr['seller_id'] !== $sellerId || $ocr['status'] !== 'PENDING') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Yêu cầu hủy không còn hiệu lực.'];
            }
            $oi = $this->lockOrderItem((int) $ocr['order_item_id']);
            if ($oi === null || $oi['status'] !== 'CONFIRMED') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Trạng thái đơn hàng đã thay đổi.'];
            }

            if ($approve) {
                $this->pdo->prepare("UPDATE order_cancel_request SET status = 'APPROVED' WHERE id = ?")->execute([$cancelReqId]);
                $this->cancelAndRefundOrderItem($oi, 'Người bán đã duyệt yêu cầu hủy đơn.');
            } else {
                $this->pdo->prepare("UPDATE order_cancel_request SET status = 'REJECTED' WHERE id = ?")->execute([$cancelReqId]);
                $this->notifications->send((int) $oi['buyer_id'], "Yêu cầu hủy đơn hàng #{$oi['id']} bị người bán từ chối.");
            }
            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /** @return array{ok: bool, error?: string} */
    public function confirmReceived(int $orderItemId, ?int $expectedBuyerId = null, bool $isAuto = false): array
    {
        $ownTx = !$this->pdo->inTransaction();
        if ($ownTx) $this->pdo->beginTransaction();
        try {
            $oi = $this->lockOrderItem($orderItemId);
            if ($oi === null) {
                if ($ownTx) $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy đơn hàng.'];
            }
            if ($expectedBuyerId !== null && (int) $oi['buyer_id'] !== $expectedBuyerId) {
                if ($ownTx) $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Bạn không có quyền xác nhận đơn hàng này.'];
            }
            if ($oi['status'] !== 'DELIVERED') {
                if ($ownTx) $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Chỉ xác nhận nhận hàng khi đơn đang ở trạng thái Đã giao.'];
            }

            $this->payoutEscrowToSeller($orderItemId, (int) $oi['seller_id']);
            $this->pdo->prepare("UPDATE order_item SET status = 'COMPLETED', status_changed_at = NOW() WHERE id = ?")->execute([$orderItemId]);
            $msg = $isAuto
                ? "Đơn hàng #{$orderItemId} đã tự động hoàn thành sau 7 ngày và chuyển tiền cho bạn."
                : "Người mua đã xác nhận nhận đơn hàng #{$orderItemId}. Tiền đã được chuyển vào ví của bạn.";
            $this->notifications->send((int) $oi['seller_id'], $msg);

            if ($ownTx) $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($ownTx && $this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    // =========================================================================
    // UC-65 & UC-67: DISPUTES (CN-39, CN-40)
    // =========================================================================

    /** @return array{ok: bool, error?: string, dispute_id?: int} */
    public function openDispute(int $orderItemId, int $buyerId, string $reason, ?string $evidenceUrl = null): array
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập lý do tranh chấp.'];
        }
        $this->pdo->beginTransaction();
        try {
            $oi = $this->lockOrderItem($orderItemId);
            if ($oi === null || (int) $oi['buyer_id'] !== $buyerId) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy đơn hàng.'];
            }
            if ($oi['status'] !== 'DELIVERED') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Chỉ gửi tranh chấp khi đơn hàng ở trạng thái Đã giao.'];
            }

            $this->pdo->prepare(
                "INSERT INTO dispute (order_item_id, reason, evidence_url, status, created_at) VALUES (?, ?, ?, 'OPEN', NOW())"
            )->execute([$orderItemId, $cleanReason, $evidenceUrl]);
            $disputeId = (int) $this->pdo->lastInsertId();

            $this->pdo->prepare("UPDATE order_item SET status = 'DISPUTED', status_changed_at = NOW() WHERE id = ?")->execute([$orderItemId]);
            $this->tasks->create('MARKET', 'DISPUTE', $disputeId, 'OPEN');
            $this->notifications->send((int) $oi['seller_id'], "Người mua đã báo chưa nhận được đơn hàng #{$orderItemId}. Lý do: {$cleanReason}");

            $this->pdo->commit();
            return ['ok' => true, 'dispute_id' => $disputeId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /** @return array{ok: bool, error?: string} */
    public function resolveDispute(int $disputeId, int $managerId, string $resolution, string $reason, string $internalNote = ''): array
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            return ['ok' => false, 'error' => 'Bắt buộc nhập lý do giải quyết tranh chấp.'];
        }
        if (!in_array($resolution, ['REFUND_BUYER', 'PAY_SELLER'], true)) {
            return ['ok' => false, 'error' => 'Quyết định giải quyết không hợp lệ.'];
        }

        $this->pdo->beginTransaction();
        try {
            $dStmt = $this->pdo->prepare('SELECT * FROM dispute WHERE id = ? FOR UPDATE');
            $dStmt->execute([$disputeId]);
            $d = $dStmt->fetch();
            if ($d === false || $d['status'] !== 'OPEN') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Tranh chấp không còn ở trạng thái Chờ giải quyết.'];
            }
            $oi = $this->lockOrderItem((int) $d['order_item_id']);
            if ($oi === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Không tìm thấy chi tiết đơn hàng.'];
            }

            if ($resolution === 'REFUND_BUYER') {
                $this->refundEscrowToBuyer((int) $oi['id'], (int) $oi['buyer_id']);
                $summary = 'Hoàn tiền cho người mua';
            } else {
                $this->payoutEscrowToSeller((int) $oi['id'], (int) $oi['seller_id']);
                $summary = 'Chuyển tiền cho người bán';
            }

            $this->pdo->prepare("UPDATE order_item SET status = 'RESOLVED', status_changed_at = NOW() WHERE id = ?")->execute([(int) $oi['id']]);
            $this->pdo->prepare(
                "UPDATE dispute SET handler_id = ?, status = 'RESOLVED', resolution = ?, resolution_reason = ?, internal_note = ? WHERE id = ?"
            )->execute([$managerId, $resolution, $cleanReason, trim($internalNote) ?: null, $disputeId]);
            $this->tasks->markDoneByRef('DISPUTE', $disputeId);

            $msg = "Tranh chấp đơn hàng #{$oi['id']} đã được giải quyết: {$summary}. Lý do: {$cleanReason}";
            $this->notifications->sendMany([(int) $oi['buyer_id'], (int) $oi['seller_id']], $msg);

            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /** UC-66: Product review after DELIVERED/COMPLETED/RESOLVED */
    /** @return array{ok: bool, error?: string} */
    public function submitReview(int $orderItemId, int $buyerId, int $rating, string $content): array
    {
        $clean = trim($content);
        if ($rating < 1 || $rating > 5 || $clean === '') {
            return ['ok' => false, 'error' => 'Vui lòng chọn số sao (1-5) và nhập nội dung đánh giá.'];
        }
        $oi = $this->lockOrderItem($orderItemId);
        if ($oi === null || (int) $oi['buyer_id'] !== $buyerId || !in_array($oi['status'], ['DELIVERED', 'COMPLETED', 'RESOLVED'], true)) {
            return ['ok' => false, 'error' => 'Bạn chỉ đánh giá được sản phẩm đã nhận.'];
        }
        try {
            $this->pdo->prepare(
                'INSERT INTO product_review (product_id, order_item_id, student_id, rating, content) VALUES (?, ?, ?, ?, ?)'
            )->execute([(int) $oi['product_id'], $orderItemId, $buyerId, $rating, $clean]);
            return ['ok' => true];
        } catch (\PDOException) {
            return ['ok' => false, 'error' => 'Bạn đã đánh giá đơn hàng này rồi.'];
        }
    }

    /**
     * Auto-cancel helper called by DeadlineService inside a transaction.
     * @param array<string, mixed> $oi
     */
    public function cancelAndRefundOrderItem(array $oi, string $reason): void
    {
        $oiId = (int) $oi['id'];
        $this->refundEscrowToBuyer($oiId, (int) $oi['buyer_id']);
        $this->pdo->prepare("UPDATE order_item SET status = 'CANCELLED', status_changed_at = NOW() WHERE id = ?")->execute([$oiId]);
        $this->pdo->prepare("UPDATE order_cancel_request SET status = 'VOIDED' WHERE order_item_id = ? AND status = 'PENDING'")->execute([$oiId]);
        $this->pdo->prepare("UPDATE product SET quantity = quantity + ?, status = 'IN_STOCK' WHERE id = ? AND status <> 'HIDDEN'")
            ->execute([(int) $oi['quantity'], (int) $oi['product_id']]);
        $this->notifications->send((int) $oi['buyer_id'], "Đơn hàng #{$oiId} đã bị hủy và hoàn tiền vào ví. {$reason}");
    }

    /** @return array<string, mixed>|null */
    public function lockOrderItem(int $orderItemId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT oi.*, po.buyer_id FROM order_item oi INNER JOIN purchase_order po ON po.id = oi.purchase_order_id WHERE oi.id = ? FOR UPDATE'
        );
        $stmt->execute([$orderItemId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    private function refundEscrowToBuyer(int $orderItemId, int $buyerId): void
    {
        $ehStmt = $this->pdo->prepare('SELECT * FROM escrow_hold WHERE order_item_id = ? FOR UPDATE');
        $ehStmt->execute([$orderItemId]);
        $eh = $ehStmt->fetch();
        if ($eh === false || $eh['status'] !== 'HELD') return;

        $wallet = $this->financeRepo->findWalletByStudentForUpdate($buyerId);
        if ($wallet !== null) {
            $amt = (float) $eh['amount'];
            $this->pdo->prepare('UPDATE wallet SET balance = balance + ? WHERE id = ?')->execute([$amt, (int) $wallet['id']]);
            $this->pdo->prepare(
                "INSERT INTO wallet_transaction (wallet_id, escrow_hold_id, transaction_type, amount, created_at) VALUES (?, ?, 'ORDER_REFUND', ?, NOW())"
            )->execute([(int) $wallet['id'], (int) $eh['id'], $amt]);
        }
        $this->pdo->prepare("UPDATE escrow_hold SET status = 'RETURNED', released_at = NOW() WHERE id = ?")->execute([(int) $eh['id']]);
    }

    private function payoutEscrowToSeller(int $orderItemId, int $sellerId): void
    {
        $ehStmt = $this->pdo->prepare('SELECT * FROM escrow_hold WHERE order_item_id = ? FOR UPDATE');
        $ehStmt->execute([$orderItemId]);
        $eh = $ehStmt->fetch();
        if ($eh === false || $eh['status'] !== 'HELD') return;

        $wallet = $this->financeRepo->findWalletByStudentForUpdate($sellerId);
        if ($wallet !== null) {
            $amt = (float) $eh['amount'];
            $this->pdo->prepare('UPDATE wallet SET balance = balance + ? WHERE id = ?')->execute([$amt, (int) $wallet['id']]);
            $this->pdo->prepare(
                "INSERT INTO wallet_transaction (wallet_id, escrow_hold_id, transaction_type, amount, created_at) VALUES (?, ?, 'ORDER_PAYOUT', ?, NOW())"
            )->execute([(int) $wallet['id'], (int) $eh['id'], $amt]);
        }
        $this->pdo->prepare("UPDATE escrow_hold SET status = 'RELEASED', released_at = NOW() WHERE id = ?")->execute([(int) $eh['id']]);
    }
}
