<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
/** @var array<string, mixed> $fund */
/** @var array<int, array<string, mixed>> $fundTxs */
/** @var array<int, array<string, mixed>> $topUps */
/** @var array<int, array<string, mixed>> $withdrawals */
/** @var array<int, array<string, mixed>> $fundRequests */
/** @var array<int, array<string, mixed>> $students */
/** @var int $managerId */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <div class="small text-muted mb-1">Khu vực quản lý / Tài chính</div>
        <h1 class="h3 fw-bold mb-1">Quản lý tài chính &amp; Quỹ trường</h1>
        <p class="text-secondary mb-0">Duyệt nạp/rút ví sinh viên, quản lý quỹ (duyệt 2 người) và chuyển tiền cho sinh viên.</p>
    </div>
    <div class="mingu-stat-card py-2 px-4 text-end">
        <div class="small text-muted fw-semibold">Số dư quỹ trường</div>
        <div class="h4 fw-bold text-primary mb-0"><?= e(format_vnd($fund['balance'] ?? 0)) ?></div>
    </div>
</div>

<!-- 1. Top-up approvals -->
<h2 class="h5 fw-bold mb-2">Yêu cầu nạp ví sinh viên</h2>
<div class="mingu-table-wrap mb-4">
    <table class="table mingu-table">
        <thead><tr><th>Sinh viên</th><th>Mã GD</th><th>Số tiền</th><th>Chứng từ</th><th>Trạng thái</th><th class="text-end">Xử lý</th></tr></thead>
        <tbody>
            <?php if (empty($topUps)): ?>
                <tr><td colspan="6" class="text-center text-muted py-3">Chưa có yêu cầu nạp tiền nào.</td></tr>
            <?php else: ?>
                <?php foreach ($topUps as $t): ?>
                    <tr>
                        <td><div class="fw-semibold"><?= e($t['student_name']) ?></div><div class="small text-muted"><?= e($t['student_email']) ?></div></td>
                        <td class="small fw-semibold"><?= e($t['bank_transaction_code']) ?></td>
                        <td class="fw-semibold"><?= e(format_vnd($t['amount'])) ?></td>
                        <td><a href="<?= e($t['bill_image_url']) ?>" target="_blank" rel="noopener" class="small">Xem ảnh</a></td>
                        <td><span class="mingu-badge <?= e(Labels::badgeClass($t['status'])) ?>"><?= e(Labels::get('approval_status', $t['status'])) ?></span></td>
                        <td class="text-end">
                            <?php if ($t['status'] === 'PENDING'): ?>
                                <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                    <form action="/quan-ly/tai-chinh/nap-tien/<?= (int) $t['id'] ?>/duyet" method="post" class="d-inline">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="decision" value="approve">
                                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-3"
                                                data-confirm="Duyệt nạp <?= e(format_vnd($t['amount'])) ?> vào ví <?= e($t['student_name']) ?>?">Duyệt</button>
                                    </form>
                                    <form action="/quan-ly/tai-chinh/nap-tien/<?= (int) $t['id'] ?>/duyet" method="post" class="d-inline-flex gap-1">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="decision" value="reject">
                                        <input type="text" name="reject_reason" class="form-control form-control-sm rounded-pill" style="width:150px;" placeholder="Lý do từ chối" required>
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2">Từ chối</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="small text-muted"><?= e($t['reject_reason'] ?: 'Đã xử lý') ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- 2. Withdrawal approvals -->
<h2 class="h5 fw-bold mb-2">Yêu cầu rút ví sinh viên</h2>
<div class="mingu-table-wrap mb-4">
    <table class="table mingu-table">
        <thead><tr><th>Sinh viên</th><th>Tài khoản nhận</th><th>Số tiền</th><th>Trạng thái</th><th class="text-end">Xử lý</th></tr></thead>
        <tbody>
            <?php if (empty($withdrawals)): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">Chưa có yêu cầu rút tiền nào.</td></tr>
            <?php else: ?>
                <?php foreach ($withdrawals as $w): ?>
                    <tr>
                        <td><div class="fw-semibold"><?= e($w['student_name']) ?></div><div class="small text-muted"><?= e(format_datetime($w['created_at'])) ?></div></td>
                        <td class="small">
                            <strong><?= e($w['bank_name']) ?></strong> — <?= e($w['account_number']) ?><br>
                            <?= e($w['account_holder']) ?>
                            <?php if (!empty($w['qr_image_url'])): ?> • <a href="<?= e($w['qr_image_url']) ?>" target="_blank" rel="noopener">QR</a><?php endif; ?>
                        </td>
                        <td class="fw-semibold"><?= e(format_vnd($w['amount'])) ?></td>
                        <td><span class="mingu-badge <?= e(Labels::badgeClass($w['status'])) ?>"><?= e(Labels::get('approval_status', $w['status'])) ?></span></td>
                        <td class="text-end">
                            <?php if ($w['status'] === 'PENDING'): ?>
                                <div class="d-flex flex-column gap-1 align-items-end">
                                    <form action="/quan-ly/tai-chinh/rut-tien/<?= (int) $w['id'] ?>/duyet" method="post" enctype="multipart/form-data" class="d-flex gap-1 align-items-center">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="decision" value="approve">
                                        <input type="file" name="proof_image" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm" style="width:165px;" required>
                                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">Duyệt</button>
                                    </form>
                                    <form action="/quan-ly/tai-chinh/rut-tien/<?= (int) $w['id'] ?>/duyet" method="post" class="d-flex gap-1 align-items-center">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="decision" value="reject">
                                        <input type="text" name="reject_reason" class="form-control form-control-sm rounded-pill" style="width:165px;" placeholder="Lý do từ chối" required>
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2">Từ chối</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="small text-muted"><?= e($w['reject_reason'] ?: 'Đã xử lý') ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- 3. Fund Deposit/Withdraw & Transfer to Student -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="mingu-card h-100">
            <h5 class="fw-bold mb-1">Tạo yêu cầu Nạp / Rút quỹ</h5>
            <p class="small text-muted mb-3">Bắt buộc do một quản lý tài chính <strong>khác</strong> duyệt.</p>
            <form action="/quan-ly/tai-chinh/quy/yeu-cau" method="post" enctype="multipart/form-data">
                <?= Csrf::field() ?>
                <div class="row g-2 mb-2">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Loại yêu cầu</label>
                        <select name="request_type" class="form-select form-select-sm rounded-3" required>
                            <option value="DEPOSIT">Nạp quỹ</option>
                            <option value="WITHDRAW">Rút quỹ</option>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Số tiền (đ)</label>
                        <input type="number" name="amount" min="1000" step="1000" class="form-control form-control-sm rounded-3" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Ảnh chứng từ (nếu có)</label>
                    <input type="file" name="evidence_image" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm rounded-3">
                </div>
                <button type="submit" class="btn mingu-btn-dark mingu-btn-pill btn-sm px-4">Gửi yêu cầu quỹ</button>
            </form>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="mingu-card h-100">
            <h5 class="fw-bold mb-1">Chuyển tiền từ quỹ cho sinh viên</h5>
            <p class="small text-muted mb-3">Tiền vào giữ trung gian; tự động cộng ví sau 7 ngày nếu sinh viên chưa xác nhận.</p>
            <form action="/quan-ly/tai-chinh/quy/chuyen-sinh-vien" method="post">
                <?= Csrf::field() ?>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Sinh viên nhận</label>
                    <select name="recipient_id" class="form-select form-select-sm rounded-3" required>
                        <option value="">-- Chọn sinh viên --</option>
                        <?php foreach ($students as $st): ?>
                            <option value="<?= (int) $st['id'] ?>"><?= e($st['full_name']) ?> (<?= e($st['class_name']) ?> — <?= e($st['vku_email']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Số tiền chuyển (đ)</label>
                    <input type="number" name="amount" min="1000" step="1000" class="form-control form-control-sm rounded-3" required>
                </div>
                <button type="submit" class="btn mingu-btn-navy mingu-btn-pill btn-sm px-4"
                        data-confirm="Chuyển tiền từ quỹ trường sang giữ trung gian cho sinh viên đã chọn?">
                    Chuyển tiền
                </button>
            </form>
        </div>
    </div>
</div>

<!-- 4. Fund Requests List -->
<h2 class="h5 fw-bold mb-2">Danh sách yêu cầu quỹ &amp; chuyển tiền</h2>
<div class="mingu-table-wrap mb-4">
    <table class="table mingu-table">
        <thead><tr><th>Loại</th><th>Người tạo</th><th>Người nhận</th><th>Số tiền</th><th>Trạng thái</th><th class="text-end">Duyệt</th></tr></thead>
        <tbody>
            <?php if (empty($fundRequests)): ?>
                <tr><td colspan="6" class="text-center text-muted py-3">Chưa có yêu cầu quỹ nào.</td></tr>
            <?php else: ?>
                <?php foreach ($fundRequests as $fr): ?>
                    <tr>
                        <td><?= e(Labels::get('fund_request_type', $fr['request_type'])) ?></td>
                        <td><?= e($fr['creator_name']) ?></td>
                        <td><?= e($fr['recipient_name'] ?: '—') ?></td>
                        <td class="fw-semibold"><?= e(format_vnd($fr['amount'])) ?></td>
                        <td><span class="mingu-badge <?= e(Labels::badgeClass($fr['status'])) ?>"><?= e(Labels::get('fund_request_status', $fr['status'])) ?></span></td>
                        <td class="text-end">
                            <?php if ($fr['status'] === 'PENDING' && in_array($fr['request_type'], ['DEPOSIT', 'WITHDRAW'], true)): ?>
                                <?php if ((int) $fr['creator_id'] === $managerId): ?>
                                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" disabled title="Người duyệt phải khác người tạo">Chờ quản lý khác</button>
                                <?php else: ?>
                                    <div class="d-inline-flex gap-1">
                                        <form action="/quan-ly/tai-chinh/quy/<?= (int) $fr['id'] ?>/duyet" method="post" class="d-inline">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="decision" value="approve">
                                            <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">Duyệt</button>
                                        </form>
                                        <form action="/quan-ly/tai-chinh/quy/<?= (int) $fr['id'] ?>/duyet" method="post" class="d-inline-flex gap-1">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="decision" value="reject">
                                            <input type="text" name="reject_reason" class="form-control form-control-sm rounded-pill" style="width:130px;" placeholder="Lý do" required>
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2">Từ chối</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="small text-muted"><?= e($fr['reviewer_name'] ? 'Duyệt: ' . $fr['reviewer_name'] : ($fr['escrow_status'] ? Labels::get('escrow_status', $fr['escrow_status']) : '—')) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- 5. Fund Transactions Ledger -->
<h2 class="h5 fw-bold mb-2">Lịch sử thu chi quỹ trường</h2>
<div class="mingu-table-wrap">
    <table class="table mingu-table">
        <thead><tr><th>Thời gian</th><th>Loại</th><th>Nguồn</th><th class="text-end">Số tiền</th></tr></thead>
        <tbody>
            <?php if (empty($fundTxs)): ?>
                <tr><td colspan="4" class="text-center text-muted py-3">Chưa có giao dịch quỹ nào.</td></tr>
            <?php else: ?>
                <?php foreach ($fundTxs as $ft): ?>
                    <tr>
                        <td class="text-muted"><?= e(format_datetime($ft['created_at'])) ?></td>
                        <td><span class="mingu-badge <?= $ft['transaction_type'] === 'INCOME' ? 'badge-soft-success' : 'badge-soft-danger' ?>"><?= e(Labels::get('fund_tx_type', $ft['transaction_type'])) ?></span></td>
                        <td class="small"><?= $ft['invoice_id'] ? 'Hóa đơn #' . (int) $ft['invoice_id'] : 'Yêu cầu quỹ #' . (int) $ft['fund_request_id'] ?></td>
                        <td class="text-end fw-semibold <?= $ft['transaction_type'] === 'INCOME' ? 'text-success' : 'text-danger' ?>">
                            <?= $ft['transaction_type'] === 'INCOME' ? '+' : '-' ?><?= e(format_vnd($ft['amount'])) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
