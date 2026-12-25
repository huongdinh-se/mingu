<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
/** @var array<int, array<string, mixed>> $disputes */
?>
<div class="mb-4">
    <div class="small text-muted mb-1">Khu vực quản lý / Mua bán</div>
    <h1 class="h3 fw-bold mb-1">Giải quyết tranh chấp đơn hàng</h1>
    <p class="text-secondary mb-0">Danh sách xếp cũ nhất lên đầu. Bắt buộc ghi rõ lý do khi quyết định hoàn tiền hoặc chuyển tiền.</p>
</div>

<div class="d-flex flex-column gap-3">
    <?php if (empty($disputes)): ?>
        <div class="mingu-card text-center text-muted py-4">Hiện không có tranh chấp đơn hàng nào.</div>
    <?php else: ?>
        <?php foreach ($disputes as $d): ?>
            <div class="mingu-card">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <div class="fw-bold">Tranh chấp #<?= (int) $d['id'] ?> — Đơn #<?= (int) $d['order_item_id'] ?> (<?= e($d['product_name']) ?>)</div>
                        <div class="small text-muted">
                            Người mua: <strong><?= e($d['buyer_name']) ?></strong> • Người bán: <strong><?= e($d['seller_name']) ?></strong> •
                            Tiền đang giữ: <strong class="text-primary"><?= e(format_vnd($d['escrow_amount'] ?? ($d['quantity'] * $d['unit_price']))) ?></strong>
                        </div>
                    </div>
                    <span class="mingu-badge <?= e(Labels::badgeClass($d['status'])) ?>"><?= e(Labels::get('dispute_status', $d['status'])) ?></span>
                </div>
                <div class="small bg-light p-2 rounded-3 border mb-3">
                    <strong>Lý do người mua:</strong> <?= e($d['reason']) ?>
                    <?php if (!empty($d['evidence_url'])): ?> • <a href="<?= e($d['evidence_url']) ?>" target="_blank" rel="noopener">Xem ảnh minh chứng</a><?php endif; ?>
                </div>

                <?php if ($d['status'] === 'OPEN'): ?>
                    <form action="/quan-ly/tranh-chap/<?= (int) $d['id'] ?>/giai-quyet" method="post" class="row g-2">
                        <?= Csrf::field() ?>
                        <div class="col-md-4"><input type="text" name="internal_note" class="form-control form-control-sm rounded-3" placeholder="Ghi chú nội bộ (chỉ quản lý thấy)"></div>
                        <div class="col-md-4"><input type="text" name="resolution_reason" class="form-control form-control-sm rounded-3" placeholder="Lý do quyết định (bắt buộc) *" required></div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" name="resolution" value="REFUND_BUYER" class="btn btn-sm btn-outline-danger rounded-pill flex-grow-1">Hoàn người mua</button>
                            <button type="submit" name="resolution" value="PAY_SELLER" class="btn btn-sm btn-success rounded-pill flex-grow-1">Trả người bán</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="small text-secondary">
                        <strong>Kết quả:</strong> <?= e(Labels::get('dispute_resolution', $d['resolution'])) ?> — <?= e($d['resolution_reason']) ?>
                        <?php if (!empty($d['internal_note'])): ?><div class="text-muted">Ghi chú nội bộ: <?= e($d['internal_note']) ?></div><?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
