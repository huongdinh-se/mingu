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
$pendingTransfers = array_filter($transfers ?? [], static fn(array $t): bool => $t['status'] !== 'CONFIRMED' && $t['escrow_status'] === 'HELD');
$unpaidCount = count(array_filter($invoices ?? [], static fn(array $i): bool => $i['status'] === 'UNPAID'));
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div>
        <div class="small text-muted mb-1">Tài chính / Ví và hóa đơn</div>
        <h1 class="h4 fw-bold mb-1">Ví và hóa đơn</h1>
        <div class="small text-muted">Số dư ví hiện tại</div>
        <div class="h2 fw-bold mb-0" style="color:#1E3A5F;"><?= e(format_vnd($wallet['balance'] ?? 0)) ?></div>
    </div>
    <div class="mingu-tabs" role="tablist" id="financeTabs">
        <button type="button" class="mingu-tab active" data-tab-target="tab-nap-rut">Nạp &amp; Rút tiền</button>
        <button type="button" class="mingu-tab" data-tab-target="tab-hoa-don">Hóa đơn (<?= count($invoices) ?>)</button>
        <button type="button" class="mingu-tab" data-tab-target="tab-lich-su-vi">Lịch sử ví (<?= count($transactions) ?>)</button>
        <button type="button" class="mingu-tab" data-tab-target="tab-lich-su-nr">Yêu cầu nạp / rút</button>
    </div>
</div>

<div class="mingu-bento-panel py-2 px-3 d-flex align-items-center gap-2 small mb-3" style="border-radius:14px;">
    <i class="bi bi-info-circle-fill text-primary flex-shrink-0"></i>
    <span><strong>Hướng dẫn:</strong> Nạp tiền cần ảnh chứng từ và mã giao dịch ngân hàng. Rút tiền tối đa 1 lần/ngày (số dư bị trừ ngay khi gửi yêu cầu).<?= $unpaidCount > 0 ? ' Bạn đang có <strong>' . $unpaidCount . ' hóa đơn chưa thanh toán</strong>.' : '' ?></span>
</div>

<?php if (!empty($pendingTransfers)): ?>
    <div class="mingu-white-box mb-3">
        <h6 class="fw-bold mb-2"><i class="bi bi-cash-stack me-2"></i>Khoản tiền chuyển từ quỹ chờ xác nhận</h6>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($pendingTransfers as $tr): ?>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-2 px-3 rounded-3" style="background:#F4F4F5;">
                    <div>
                        <div class="fw-bold small"><?= e(format_vnd($tr['amount'])) ?> <span class="text-muted fw-normal">từ <?= e($tr['creator_name']) ?></span></div>
                        <div class="small text-muted">Chuyển lúc <?= e(format_datetime($tr['escrow_created_at'])) ?> • Tự động cộng ví sau 7 ngày</div>
                    </div>
                    <form action="/sinh-vien/vi/xac-nhan-chuyen/<?= (int) $tr['id'] ?>" method="post">
                        <?= Csrf::field() ?>
                        <button type="submit" class="btn mingu-btn-navy mingu-btn-pill btn-sm px-3"
                                data-confirm="Xác nhận đã nhận <?= e(format_vnd($tr['amount'])) ?> vào ví?"
                                data-confirm-title="Xác nhận nhận tiền">Xác nhận nhận tiền</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Tab 1: Nạp & Rút tiền -->
<div class="finance-tab-pane" id="tab-nap-rut">
    <div class="row g-3 align-items-stretch">
        <div class="col-lg-6">
            <div class="mingu-white-box h-100 d-flex flex-column">
                <h6 class="fw-bold mb-3">Biểu mẫu nạp tiền</h6>
                <div class="d-flex gap-3 align-items-center p-2 px-3 rounded-3 mb-3" style="background:#F4F4F5;">
                    <img src="<?= e($bankQr['qr_image'] ?? '/assets/img/vku-demo-qr.svg') ?>" alt="QR Chuyển khoản" width="76" height="76" class="rounded-2 bg-white">
                    <div class="small">
                        <div class="fw-bold"><?= e($bankQr['bank_name'] ?? 'VietinBank (Demo)') ?></div>
                        <div>STK: <strong><?= e($bankQr['account_number'] ?? '') ?></strong></div>
                        <div class="text-muted"><?= e($bankQr['account_holder'] ?? '') ?></div>
                    </div>
                </div>
                <form action="/sinh-vien/vi/nap-tien" method="post" enctype="multipart/form-data" class="d-flex flex-column flex-grow-1">
                    <?= Csrf::field() ?>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Ảnh chứng từ chuyển khoản <span class="text-danger">*</span></label>
                        <input type="file" name="bill_image" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm rounded-3" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold mb-1">Số tiền nạp (đ) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" min="1000" step="1000" class="form-control form-control-sm rounded-3" placeholder="100000" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold mb-1">Mã giao dịch NH <span class="text-danger">*</span></label>
                            <input type="text" name="bank_transaction_code" maxlength="100" class="form-control form-control-sm rounded-3" placeholder="VD: MB2612..." required>
                        </div>
                    </div>
                    <button type="submit" class="btn mingu-btn-navy mingu-btn-pill btn-sm px-4 w-100 mt-auto">Gửi yêu cầu nạp tiền</button>
                </form>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="mingu-white-box h-100 d-flex flex-column">
                <h6 class="fw-bold mb-1">Biểu mẫu rút tiền</h6>
                <p class="small text-muted mb-3">Tối đa 1 lần/ngày. Ví bị trừ ngay khi gửi yêu cầu.</p>
                <form action="/sinh-vien/vi/rut-tien" method="post" enctype="multipart/form-data" class="d-flex flex-column flex-grow-1">
                    <?= Csrf::field() ?>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Ngân hàng nhận <span class="text-danger">*</span></label>
                        <input type="text" name="bank_name" class="form-control form-control-sm rounded-3" placeholder="VietinBank, MB,..." required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold mb-1">Số tài khoản <span class="text-danger">*</span></label>
                            <input type="text" name="account_number" class="form-control form-control-sm rounded-3" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold mb-1">Chủ tài khoản <span class="text-danger">*</span></label>
                            <input type="text" name="account_holder" class="form-control form-control-sm rounded-3" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold mb-1">Ảnh QR nhận tiền</label>
                            <input type="file" name="qr_image" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm rounded-3">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold mb-1">Số tiền rút (đ) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" min="1000" step="1000" class="form-control form-control-sm rounded-3" required>
                        </div>
                    </div>
                    <button type="submit" class="btn mingu-btn-dark mingu-btn-pill btn-sm px-4 w-100 mt-auto"
                            data-confirm="Số dư ví sẽ bị trừ ngay khi gửi yêu cầu rút tiền. Bạn chắc chắn muốn tiếp tục?"
                            data-confirm-title="Xác nhận rút tiền">Gửi yêu cầu rút tiền</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Tab 2: Hóa đơn -->
<div class="finance-tab-pane d-none" id="tab-hoa-don">
    <div class="mingu-table-wrap">
        <table class="table mingu-table">
            <thead><tr><th>Loại hóa đơn</th><th>Số tiền</th><th>Hạn thanh toán</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
            <tbody>
                <?php if (empty($invoices)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Chưa có hóa đơn nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($invoices as $inv): ?>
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
                                                data-confirm-title="Xác nhận thanh toán">Thanh toán bằng ví</button>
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

<!-- Tab 3: Lịch sử ví -->
<div class="finance-tab-pane d-none" id="tab-lich-su-vi">
    <div class="mingu-table-wrap">
        <table class="table mingu-table">
            <thead><tr><th>Thời gian</th><th>Loại giao dịch</th><th class="text-end">Số tiền</th></tr></thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr><td colspan="3" class="text-center text-muted py-4">Chưa có giao dịch ví nào.</td></tr>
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

<!-- Tab 4: Lịch sử yêu cầu nạp & rút -->
<div class="finance-tab-pane d-none" id="tab-lich-su-nr">
    <div class="row g-3">
        <div class="col-lg-6">
            <h6 class="fw-bold mb-2">Lịch sử yêu cầu nạp tiền</h6>
            <div class="mingu-table-wrap">
                <table class="table mingu-table">
                    <thead><tr><th>Mã GD</th><th>Số tiền</th><th>Trạng thái</th><th>Ghi chú</th></tr></thead>
                    <tbody>
                        <?php if (empty($topUps)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">Chưa có yêu cầu nạp tiền.</td></tr>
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
            <h6 class="fw-bold mb-2">Lịch sử yêu cầu rút tiền</h6>
            <div class="mingu-table-wrap">
                <table class="table mingu-table">
                    <thead><tr><th>Ngày gửi</th><th>Số tiền</th><th>Trạng thái</th><th>Ghi chú</th></tr></thead>
                    <tbody>
                        <?php if (empty($withdrawals)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">Chưa có yêu cầu rút tiền.</td></tr>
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
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const buttons = document.querySelectorAll('#financeTabs [data-tab-target]');
    const panes = document.querySelectorAll('.finance-tab-pane');
    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-tab-target');
            buttons.forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            panes.forEach((p) => p.classList.toggle('d-none', p.id !== targetId));
        });
    });
});
</script>
