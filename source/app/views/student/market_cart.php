<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
/** @var array<int, array<string, mixed>> $cartItems */
/** @var array<int, array<string, mixed>> $orders */
/** @var float $walletBal */
$cartTotal = 0.0;
foreach ($cartItems as $ci) {
    $cartTotal += (float) $ci['price'] * (int) $ci['quantity'];
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <div class="small text-muted mb-1"><a href="/sinh-vien/mua-ban" class="text-decoration-none text-muted">Mua bán</a> / Giỏ hàng &amp; Đơn mua</div>
        <h1 class="h3 fw-bold mb-1">Giỏ hàng &amp; Đơn mua</h1>
        <p class="text-secondary mb-0">Số dư ví: <strong class="text-primary"><?= e(format_vnd($walletBal)) ?></strong></p>
    </div>
    <a href="/sinh-vien/mua-ban/don-ban" class="btn mingu-btn-outline mingu-btn-pill">Xem đơn bán</a>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Giỏ hàng của tôi (<?= count($cartItems) ?>)</h5>
            <?php if (empty($cartItems)): ?>
                <p class="small text-muted mb-0">Giỏ hàng trống.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-2 mb-3">
                    <?php foreach ($cartItems as $ci): ?>
                        <div class="d-flex justify-content-between align-items-center border rounded-3 p-2 bg-light small">
                            <div>
                                <div class="fw-semibold"><?= e($ci['name']) ?></div>
                                <div class="text-muted">Người bán: <?= e($ci['seller_name']) ?> • SL: <?= (int) $ci['quantity'] ?> • <?= e(format_vnd($ci['price'])) ?></div>
                            </div>
                            <form action="/sinh-vien/mua-ban/gio-hang/<?= (int) $ci['id'] ?>/xoa" method="post">
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="d-flex justify-content-between align-items-center border-top pt-3">
                    <div><div class="small text-muted">Tổng thanh toán</div><div class="h5 fw-bold text-primary mb-0"><?= e(format_vnd($cartTotal)) ?></div></div>
                    <form action="/sinh-vien/mua-ban/dat-hang" method="post">
                        <?= Csrf::field() ?>
                        <button type="submit" class="btn mingu-btn-navy mingu-btn-pill px-4" data-confirm="Đặt hàng và tạm giữ <?= e(format_vnd($cartTotal)) ?> từ ví?">Đặt hàng</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-7">
        <h5 class="fw-bold mb-3">Đơn mua của tôi (<?= count($orders) ?>)</h5>
        <?php if (empty($orders)): ?>
            <div class="mingu-card text-center text-muted py-4">Bạn chưa có đơn mua nào.</div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($orders as $oi): ?>
                    <div class="mingu-card">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="small text-muted">Người bán: <?= e($oi['seller_name']) ?> • Mã CTĐ: #<?= (int) $oi['id'] ?></div>
                                <div class="fw-bold"><?= e($oi['product_name']) ?></div>
                                <div class="small"><?= (int) $oi['quantity'] ?> × <?= e(format_vnd($oi['unit_price'])) ?> = <strong><?= e(format_vnd((float) $oi['unit_price'] * (int) $oi['quantity'])) ?></strong></div>
                            </div>
                            <span class="mingu-badge <?= e(Labels::badgeClass($oi['status'])) ?>"><?= e(Labels::get('order_item_status', $oi['status'])) ?></span>
                        </div>

                        <?php if (!empty($oi['dispute_status'])): ?>
                            <div class="small alert alert-warning py-1 px-2 rounded-2 mb-2">
                                Tranh chấp: <strong><?= e(Labels::get('dispute_status', $oi['dispute_status'])) ?></strong>
                                <?php if (!empty($oi['dispute_resolution'])): ?> — <?= e(Labels::get('dispute_resolution', $oi['dispute_resolution'])) ?>: <?= e($oi['dispute_resolution_reason']) ?><?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex flex-wrap gap-2">
                            <?php if ($oi['status'] === 'PENDING'): ?>
                                <form action="/sinh-vien/mua-ban/don-mua/<?= (int) $oi['id'] ?>/huy" method="post"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-danger rounded-pill px-3" data-confirm="Hủy đơn hàng và nhận hoàn tiền ngay?">Hủy đơn</button></form>
                            <?php elseif ($oi['status'] === 'CONFIRMED'): ?>
                                <?php if ($oi['cancel_req_status'] === 'PENDING'): ?>
                                    <span class="small text-muted">Đang chờ người bán duyệt yêu cầu hủy</span>
                                <?php else: ?>
                                    <form action="/sinh-vien/mua-ban/don-mua/<?= (int) $oi['id'] ?>/huy" method="post"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-warning rounded-pill px-3">Gửi yêu cầu hủy</button></form>
                                <?php endif; ?>
                            <?php elseif ($oi['status'] === 'DELIVERED'): ?>
                                <form action="/sinh-vien/mua-ban/don-mua/<?= (int) $oi['id'] ?>/xac-nhan" method="post"><?= Csrf::field() ?><button class="btn btn-sm btn-success rounded-pill px-3">Xác nhận đã nhận</button></form>
                                <form action="/sinh-vien/mua-ban/don-mua/<?= (int) $oi['id'] ?>/tranh-chap" method="post" enctype="multipart/form-data" class="d-flex flex-wrap gap-1 w-100 mt-1">
                                    <?= Csrf::field() ?>
                                    <input type="text" name="reason" class="form-control form-control-sm rounded-pill flex-grow-1" placeholder="Lý do chưa nhận được sản phẩm *" required>
                                    <input type="file" name="evidence" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm" style="max-width:160px;">
                                    <input type="url" name="evidence_url" class="form-control form-control-sm rounded-pill" style="max-width:210px;" placeholder="Hoặc dán URL ảnh minh chứng">
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Báo chưa nhận được</button>
                                </form>
                            <?php endif; ?>

                            <?php if (in_array($oi['status'], ['DELIVERED', 'COMPLETED', 'RESOLVED'], true) && empty($oi['review_id'])): ?>
                                <form action="/sinh-vien/mua-ban/don-mua/<?= (int) $oi['id'] ?>/danh-gia" method="post" class="d-flex gap-1 w-100 mt-1">
                                    <?= Csrf::field() ?>
                                    <select name="rating" class="form-select form-select-sm" style="width:85px;"><option value="5">5★</option><option value="4">4★</option><option value="3">3★</option><option value="2">2★</option><option value="1">1★</option></select>
                                    <input type="text" name="content" class="form-control form-control-sm rounded-pill flex-grow-1" placeholder="Đánh giá sản phẩm..." required>
                                    <button type="submit" class="btn btn-sm mingu-btn-dark rounded-pill px-3">Đánh giá</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
