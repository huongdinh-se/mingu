<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
/** @var array<string, mixed> $wallet */
/** @var array<int, array<string, mixed>> $transactions */
/** @var array<int, array<string, mixed>> $topUps */
/** @var array<int, array<string, mixed>> $withdrawals */
/** @var array<int, array<string, mixed>> $transfers */
/** @var array<int, array<string, mixed>> $invoices */
/** @var array<string, string> $bankQr */
$creditTypes = ['TOP_UP', 'WITHDRAW_REFUND', 'INVOICE_REFUND', 'ORDER_PAYOUT', 'ORDER_REFUND', 'FUND_TRANSFER', 'REVERSAL_CREDIT'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <div class="small text-muted mb-1">Tài chính / Ví và hóa đơn</div>
        <h1 class="h3 fw-bold mb-1">Ví và giao dịch</h1>
        <div class="text-muted small">Số dư ví hiện tại</div>
        <div class="display-6 fw-bold text-primary"><?= e(format_vnd($wallet['balance'] ?? 0)) ?></div>
    </div>
    <a href="/sinh-vien/hoa-don" class="btn mingu-btn-outline mingu-btn-pill">
        <i class="bi bi-receipt me-1"></i>Xem tất cả hóa đơn (<?= count($invoices) ?>)
    </a>
</div>

<?php if (!empty($transfers)): ?>
    <?php $pendingTransfers = array_filter($transfers, static fn(array $t): bool => $t['status'] !== 'CONFIRMED' && $t['escrow_status'] === 'HELD'); ?>
    <?php if (!empty($pendingTransfers)): ?>
        <div class="mingu-card border-primary-subtle bg-light mb-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-cash-stack me-2 text-primary"></i>Khoản tiền chuyển từ quỹ chờ xác nhận</h5>
            <div class="d-flex flex-column gap-2">
                <?php foreach ($pendingTransfers as $tr): ?>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 bg-white p-3 rounded-3 border">
                        <div>
                            <div class="fw-bold"><?= e(format_vnd($tr['amount'])) ?> <span class="text-muted fw-normal small">từ <?= e($tr['creator_name']) ?></span></div>
                            <div class="small text-muted">Chuyển lúc <?= e(format_datetime($tr['escrow_created_at'])) ?> • Tự động cộng ví sau 7 ngày</div>
                        </div>
                        <form action="/sinh-vien/vi/xac-nhan-chuyen/<?= (int) $tr['id'] ?>" method="post">
                            <?= Csrf::field() ?>
                            <button type="submit" class="btn mingu-btn-navy mingu-btn-pill btn-sm px-3"
                                    data-confirm="Xác nhận đã nhận <?= e(format_vnd($tr['amount'])) ?> vào ví?"
                                    data-confirm-title="Xác nhận nhận tiền">
                                Xác nhận nhận tiền
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-lg-5 d-flex flex-column gap-4">
        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Biểu mẫu nạp tiền</h5>
            <div class="d-flex gap-3 align-items-center p-2 rounded-3 bg-light border mb-3">
                <img src="<?= e($bankQr['qr_image'] ?? '/assets/img/vku-demo-qr.svg') ?>" alt="QR Chuyển khoản" width="84" height="84" class="rounded-2 border bg-white">
                <div class="small">
                    <div class="fw-bold"><?= e($bankQr['bank_name'] ?? 'VietinBank (Demo)') ?></div>
                    <div>STK: <strong><?= e($bankQr['account_number'] ?? '') ?></strong></div>
                    <div class="text-muted"><?= e($bankQr['account_holder'] ?? '') ?></div>
                </div>
            </div>
            <form action="/sinh-vien/vi/nap-tien" method="post" enctype="multipart/form-data">
                <?= Csrf::field() ?>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Ảnh chứng từ chuyển khoản <span class="text-danger">*</span></label>
                    <input type="file" name="bill_image" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm rounded-3" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Số tiền nạp (đ) <span class="text-danger">*</span></label>
                        <input type="number" name="amount" min="1000" step="1000" class="form-control form-control-sm rounded-3" placeholder="100000" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Mã giao dịch NH <span class="text-danger">*</span></label>
                        <input type="text" name="bank_transaction_code" maxlength="100" class="form-control form-control-sm rounded-3" placeholder="VD: MB2612..." required>
                    </div>
                </div>
                <button type="submit" class="btn mingu-btn-navy mingu-btn-pill btn-sm px-4 w-100">Gửi yêu cầu nạp tiền</button>
            </form>
        </div>

        <div class="mingu-card">
            <h5 class="fw-bold mb-1">Biểu mẫu rút tiền</h5>
            <p class="small text-muted mb-3">Tối đa 1 lần/ngày. Ví bị trừ ngay khi gửi yêu cầu.</p>
            <form action="/sinh-vien/vi/rut-tien" method="post" enctype="multipart/form-data">
                <?= Csrf::field() ?>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Ngân hàng nhận <span class="text-danger">*</span></label>
                    <input type="text" name="bank_name" class="form-control form-control-sm rounded-3" placeholder="VietinBank, MB,..." required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Số tài khoản <span class="text-danger">*</span></label>
                        <input type="text" name="account_number" class="form-control form-control-sm rounded-3" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Chủ tài khoản <span class="text-danger">*</span></label>
                        <input type="text" name="account_holder" class="form-control form-control-sm rounded-3" required>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Ảnh QR nhận tiền</label>
                        <input type="file" name="qr_image" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm rounded-3">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Số tiền rút (đ) <span class="text-danger">*</span></label>
                        <input type="number" name="amount" min="1000" step="1000" class="form-control form-control-sm rounded-3" required>
                    </div>
                </div>
                <button type="submit" class="btn mingu-btn-dark mingu-btn-pill btn-sm px-4 w-100"
                        data-confirm="Số dư ví sẽ bị trừ ngay khi gửi yêu cầu rút tiền. Bạn chắc chắn muốn tiếp tục?"
                        data-confirm-title="Xác nhận rút tiền">
                    Gửi yêu cầu rút tiền
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-7 d-flex flex-column gap-4">
        <div>
            <h5 class="fw-bold mb-2">Danh sách hóa đơn</h5>
            <div class="mingu-table-wrap">
                <table class="table mingu-table">
                    <thead><tr><th>Loại hóa đơn</th><th>Số tiền</th><th>Hạn thanh toán</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
                    <tbody>
                        <?php if (empty($invoices)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">Chưa có hóa đơn nào.</td></tr>
                        <?php else: ?>
                            <?php foreach (array_slice($invoices, 0, 5) as $inv): ?>
                                <tr>
                                    <td>
                                        <?= e(Labels::get('invoice_type', $inv['invoice_type'])) ?>
                                        <?php if (!empty($inv['dorm_room_name'])): ?>
                                            <div class="small text-muted">Phòng <?= e($inv['dorm_room_name']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-semibold"><?= e(format_vnd($inv['amount'])) ?></td>
                                    <td class="text-muted"><?= e(format_date($inv['due_date'])) ?></td>
                                    <td><span class="mingu-badge <?= e(Labels::badgeClass($inv['status'])) ?>"><?= e(Labels::get('invoice_status', $inv['status'])) ?></span></td>
                                    <td class="text-end">
                                        <?php if ($inv['status'] === 'UNPAID'): ?>
                                            <form action="/sinh-vien/hoa-don/<?= (int) $inv['id'] ?>/thanh-toan" method="post" class="d-inline">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="return_to" value="/sinh-vien/vi">
                                                <button type="submit" class="btn btn-sm mingu-btn-navy mingu-btn-pill px-3"
                                                        data-confirm="Thanh toán hóa đơn <?= e(format_vnd($inv['amount'])) ?> bằng ví?"
                                                        data-confirm-title="Xác nhận thanh toán">
                                                    Thanh toán
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <h5 class="fw-bold mb-2">Lịch sử ví (chỉ ghi thêm)</h5>
            <div class="mingu-table-wrap">
                <table class="table mingu-table">
                    <thead><tr><th>Thời gian</th><th>Loại giao dịch</th><th class="text-end">Số tiền</th></tr></thead>
                    <tbody>
                        <?php if (empty($transactions)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">Chưa có giao dịch ví nào.</td></tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $tx): ?>
                                <?php $isCredit = in_array($tx['transaction_type'], $creditTypes, true); ?>
                                <tr>
                                    <td class="text-muted"><?= e(format_datetime($tx['created_at'])) ?></td>
                                    <td><?= e(Labels::get('wallet_tx_type', $tx['transaction_type'])) ?></td>
                                    <td class="text-end fw-semibold <?= $isCredit ? 'text-success' : 'text-danger' ?>">
                                        <?= $isCredit ? '+' : '-' ?><?= e(format_vnd($tx['amount'])) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <h5 class="fw-bold mb-2">Lịch sử yêu cầu nạp tiền</h5>
        <div class="mingu-table-wrap">
            <table class="table mingu-table">
                <thead><tr><th>Mã GD</th><th>Số tiền</th><th>Trạng thái</th><th>Ghi chú</th></tr></thead>
                <tbody>
                    <?php if (empty($topUps)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">Chưa có yêu cầu nạp tiền.</td></tr>
                    <?php else: ?>
                        <?php foreach ($topUps as $t): ?>
                            <tr>
                                <td class="small fw-semibold"><?= e($t['bank_transaction_code']) ?></td>
                                <td><?= e(format_vnd($t['amount'])) ?></td>
                                <td><span class="mingu-badge <?= e(Labels::badgeClass($t['status'])) ?>"><?= e(Labels::get('approval_status', $t['status'])) ?></span></td>
                                <td class="small text-muted"><?= e($t['reject_reason'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-6">
        <h5 class="fw-bold mb-2">Lịch sử yêu cầu rút tiền</h5>
        <div class="mingu-table-wrap">
            <table class="table mingu-table">
                <thead><tr><th>Ngày gửi</th><th>Số tiền</th><th>Trạng thái</th><th>Ghi chú</th></tr></thead>
                <tbody>
                    <?php if (empty($withdrawals)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">Chưa có yêu cầu rút tiền.</td></tr>
                    <?php else: ?>
                        <?php foreach ($withdrawals as $w): ?>
                            <tr>
                                <td class="small text-muted"><?= e(format_datetime($w['created_at'])) ?></td>
                                <td><?= e(format_vnd($w['amount'])) ?></td>
                                <td><span class="mingu-badge <?= e(Labels::badgeClass($w['status'])) ?>"><?= e(Labels::get('approval_status', $w['status'])) ?></span></td>
                                <td class="small text-muted">
                                    <?= e($w['reject_reason'] ?: '') ?>
                                    <?php if (!empty($w['proof_image_url'])): ?>
                                        <a href="<?= e($w['proof_image_url']) ?>" target="_blank" rel="noopener">Ảnh chứng từ</a>
                                    <?php elseif (empty($w['reject_reason'])): ?>—<?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
