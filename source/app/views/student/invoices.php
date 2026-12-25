<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
/** @var array<string, mixed> $wallet */
/** @var array<int, array<string, mixed>> $invoices */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <div class="small text-muted mb-1">Tài chính / Hóa đơn</div>
        <h1 class="h3 fw-bold mb-1">Hóa đơn của tôi</h1>
        <p class="text-secondary mb-0">Số dư ví hiện tại: <strong class="text-primary"><?= e(format_vnd($wallet['balance'] ?? 0)) ?></strong></p>
    </div>
    <a href="/sinh-vien/vi" class="btn mingu-btn-outline mingu-btn-pill">
        <i class="bi bi-wallet2 me-1"></i> Về ví &amp; Nạp tiền
    </a>
</div>

<div class="mingu-table-wrap">
    <table class="table mingu-table">
        <thead>
            <tr>
                <th>Mã</th>
                <th>Loại hóa đơn</th>
                <th>Số tiền</th>
                <th>Hạn thanh toán</th>
                <th>Trạng thái</th>
                <th class="text-end">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($invoices)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Bạn chưa có hóa đơn nào.</td></tr>
            <?php else: ?>
                <?php foreach ($invoices as $inv): ?>
                    <tr>
                        <td class="fw-semibold">#<?= (int) $inv['id'] ?></td>
                        <td>
                            <?= e(Labels::get('invoice_type', $inv['invoice_type'])) ?>
                            <?php if (!empty($inv['dorm_room_name'])): ?>
                                <div class="small text-muted">Phòng <?= e($inv['dorm_room_name']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="fw-semibold"><?= e(format_vnd($inv['amount'])) ?></td>
                        <td class="text-muted"><?= e(format_date($inv['due_date'])) ?></td>
                        <td>
                            <span class="mingu-badge <?= e(Labels::badgeClass($inv['status'])) ?>">
                                <?= e(Labels::get('invoice_status', $inv['status'])) ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <?php if ($inv['status'] === 'UNPAID'): ?>
                                <form action="/sinh-vien/hoa-don/<?= (int) $inv['id'] ?>/thanh-toan" method="post" class="d-inline">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="return_to" value="/sinh-vien/hoa-don">
                                    <button type="submit" class="btn btn-sm mingu-btn-navy mingu-btn-pill px-3"
                                            data-confirm="Xác nhận thanh toán hóa đơn #<?= (int) $inv['id'] ?> (<?= e(format_vnd($inv['amount'])) ?>) từ ví?"
                                            data-confirm-title="Xác nhận thanh toán hóa đơn">
                                        Thanh toán bằng ví
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted small">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
