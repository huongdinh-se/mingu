<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
/** @var array<int, array<string, mixed>> $orders */
?>
<div class="d-flex justify-content-between align-items-end mb-4">
    <div>
        <div class="small text-muted mb-1"><a href="/sinh-vien/mua-ban" class="text-decoration-none text-muted">Mua bán</a> / Đơn bán</div>
        <h1 class="h3 fw-bold mb-1">Quản lý đơn bán của tôi</h1>
        <p class="text-secondary mb-0">Duyệt đơn trong 2 ngày, bắt đầu giao trong 3 ngày, hoàn tất giao trong 10 ngày.</p>
    </div>
</div>

<div class="mingu-table-wrap">
    <table class="table mingu-table">
        <thead><tr><th>Mã</th><th>Sản phẩm / Người mua</th><th>Tổng tiền</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
        <tbody>
            <?php if (empty($orders)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Chưa có đơn bán nào.</td></tr>
            <?php else: ?>
                <?php foreach ($orders as $oi): ?>
                    <tr>
                        <td class="fw-semibold">#<?= (int) $oi['id'] ?></td>
                        <td class="small">
                            <div class="fw-semibold"><?= e($oi['product_name']) ?> (×<?= (int) $oi['quantity'] ?>)</div>
                            <div class="text-muted">Người mua: <?= e($oi['buyer_name']) ?></div>
                            <?php if (!empty($oi['cancel_req_id'])): ?>
                                <div class="text-warning fw-semibold mt-1">Có yêu cầu hủy từ người mua!</div>
                            <?php endif; ?>
                        </td>
                        <td class="fw-semibold"><?= e(format_vnd((float) $oi['unit_price'] * (int) $oi['quantity'])) ?></td>
                        <td><span class="mingu-badge <?= e(Labels::badgeClass($oi['status'])) ?>"><?= e(Labels::get('order_item_status', $oi['status'])) ?></span></td>
                        <td class="text-end">
                            <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                <?php if ($oi['status'] === 'PENDING'): ?>
                                    <form action="/sinh-vien/mua-ban/don-ban/<?= (int) $oi['id'] ?>/xu-ly" method="post" class="d-inline"><?= Csrf::field() ?><input type="hidden" name="action" value="confirm"><button class="btn btn-sm btn-success rounded-pill px-3">Xác nhận</button></form>
                                    <form action="/sinh-vien/mua-ban/don-ban/<?= (int) $oi['id'] ?>/xu-ly" method="post" class="d-inline"><?= Csrf::field() ?><input type="hidden" name="action" value="reject"><button class="btn btn-sm btn-outline-danger rounded-pill px-2">Từ chối</button></form>
                                <?php elseif ($oi['status'] === 'CONFIRMED'): ?>
                                    <form action="/sinh-vien/mua-ban/don-ban/<?= (int) $oi['id'] ?>/xu-ly" method="post" class="d-inline"><?= Csrf::field() ?><input type="hidden" name="action" value="ship"><button class="btn btn-sm mingu-btn-navy rounded-pill px-3">Bắt đầu giao</button></form>
                                    <?php if (!empty($oi['cancel_req_id'])): ?>
                                        <form action="/sinh-vien/mua-ban/yeu-cau-huy/<?= (int) $oi['cancel_req_id'] ?>/phan-hoi" method="post" class="d-inline"><?= Csrf::field() ?><input type="hidden" name="decision" value="approve"><button class="btn btn-sm btn-outline-danger rounded-pill px-2">Duyệt hủy</button></form>
                                        <form action="/sinh-vien/mua-ban/yeu-cau-huy/<?= (int) $oi['cancel_req_id'] ?>/phan-hoi" method="post" class="d-inline"><?= Csrf::field() ?><input type="hidden" name="decision" value="reject"><button class="btn btn-sm btn-outline-secondary rounded-pill px-2">Giữ đơn</button></form>
                                    <?php endif; ?>
                                <?php elseif ($oi['status'] === 'SHIPPING'): ?>
                                    <form action="/sinh-vien/mua-ban/don-ban/<?= (int) $oi['id'] ?>/xu-ly" method="post" class="d-inline"><?= Csrf::field() ?><input type="hidden" name="action" value="deliver"><button class="btn btn-sm btn-success rounded-pill px-3">Đã giao xong</button></form>
                                <?php else: ?>
                                    <span class="small text-muted">—</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
