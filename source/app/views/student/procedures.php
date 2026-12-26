<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;

?>
<div class="mb-4">
    <div class="small text-muted mb-1">Sinh viên / Hồ sơ thủ tục</div>
    <h1 class="h3 fw-bold mb-1">Hồ sơ thủ tục hành chính</h1>
    <p class="text-secondary mb-0">Tra cứu thủ tục, tải biểu mẫu, gửi yêu cầu và theo dõi trạng thái xử lý.</p>
</div>

<form method="get" action="/sinh-vien/thu-tuc" class="row g-2 mb-3">
    <div class="col-md-6">
        <label for="procedureSearch" class="visually-hidden">Tìm kiếm thủ tục</label>
        <input type="text" id="procedureSearch" name="q" class="form-control rounded-pill" placeholder="Tìm tên thủ tục, mô tả..." value="<?= e($filters['q'] ?? '') ?>">
    </div>
    <div class="col-md-4">
        <label for="procedureTypeFilter" class="visually-hidden">Lọc theo loại thủ tục</label>
        <select id="procedureTypeFilter" name="type" class="form-select rounded-pill">
            <option value="">Tất cả loại thủ tục</option>
            <?php foreach ($types as $t): ?>
                <option value="<?= e($t) ?>" <?= ($filters['type'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn mingu-btn-dark mingu-btn-pill w-100">Tìm</button>
    </div>
</form>

<div class="mingu-table-wrap mb-5">
    <table class="table mingu-table">
        <thead>
            <tr>
                <th>Tên thủ tục</th>
                <th>Loại</th>
                <th>Lệ phí</th>
                <th>Hạn thanh toán</th>
                <th>Trạng thái</th>
                <th class="text-end">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($procedures)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Không có thủ tục nào phù hợp.</td></tr>
            <?php else: ?>
                <?php foreach ($procedures as $p): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($p['name']) ?></div>
                            <div class="small text-muted text-truncate mingu-maxw-340"><?= e($p['description']) ?></div>
                        </td>
                        <td><?= e($p['procedure_type']) ?></td>
                        <td class="fw-semibold"><?= (float) $p['fee'] > 0 ? e(format_vnd($p['fee'])) : 'Miễn phí' ?></td>
                        <td class="text-muted"><?= (float) $p['fee'] > 0 ? (int) $p['fee_payment_deadline'] . ' ngày' : '—' ?></td>
                        <td><span class="mingu-badge <?= e(Labels::badgeClass($p['status'])) ?>"><?= e(Labels::get('procedure_status', $p['status'])) ?></span></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <?php if (!empty($p['form_file_url'])): ?>
                                    <a href="<?= e($p['form_file_url']) ?>" target="_blank" rel="noopener" class="btn btn-sm mingu-btn-outline rounded-pill px-2" title="Tải biểu mẫu">
                                        <i class="bi bi-download"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if ($p['status'] === 'ACTIVE'): ?>
                                    <a href="/sinh-vien/thu-tuc/<?= (int) $p['id'] ?>" class="btn btn-sm mingu-btn-navy mingu-btn-pill px-3">Gửi yêu cầu</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<h2 class="h5 fw-bold mb-3">Theo dõi yêu cầu của tôi (<?= count($requests) ?>)</h2>
<div class="mingu-table-wrap">
    <table class="table mingu-table">
        <thead>
            <tr>
                <th>Mã</th>
                <th>Thủ tục</th>
                <th>Ngày gửi</th>
                <th>Lệ phí / Hóa đơn</th>
                <th>Trạng thái</th>
                <th>Ghi chú</th>
                <th class="text-end">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($requests)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Bạn chưa gửi yêu cầu thủ tục nào.</td></tr>
            <?php else: ?>
                <?php foreach ($requests as $r): ?>
                    <tr>
                        <td class="fw-semibold">#<?= (int) $r['id'] ?></td>
                        <td>
                            <div class="fw-medium"><?= e($r['procedure_name']) ?></div>
                            <div class="small text-muted text-truncate mingu-maxw-240"><?= e($r['content']) ?></div>
                        </td>
                        <td class="text-muted small"><?= e(format_datetime($r['created_at'])) ?></td>
                        <td class="small">
                            <?php if (!empty($r['invoice_id']) && $r['invoice_amount'] !== null): ?>
                                <div class="fw-semibold"><?= e(format_vnd($r['invoice_amount'])) ?></div>
                                <?php if ($r['invoice_status'] !== null): ?>
                                    <span class="mingu-badge <?= e(Labels::badgeClass($r['invoice_status'])) ?>"><?= e(Labels::get('invoice_status', $r['invoice_status'])) ?></span>
                                <?php endif; ?>
                            <?php elseif (!empty($r['invoice_id'])): ?>
                                <span class="mingu-badge badge-soft-warning mingu-text-muted-emphasis">Không tìm thấy hóa đơn #<?= (int) $r['invoice_id'] ?></span>
                            <?php else: ?>
                                <span class="text-muted">Miễn phí</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="mingu-badge <?= e(Labels::badgeClass($r['status'])) ?>"><?= e(Labels::get('procedure_request_status', $r['status'])) ?></span></td>
                        <td class="small text-muted"><?= e($r['reject_reason'] ?: '—') ?></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <?php if (!empty($r['invoice_id']) && $r['invoice_status'] === 'UNPAID' && $r['status'] === 'PENDING'): ?>
                                    <form action="/sinh-vien/hoa-don/<?= (int) $r['invoice_id'] ?>/thanh-toan" method="post" class="d-inline">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="return_to" value="/sinh-vien/thu-tuc">
                                        <button type="submit" class="btn btn-sm mingu-btn-navy mingu-btn-pill px-3"
                                                data-confirm="Thanh toán lệ phí <?= e(format_vnd($r['invoice_amount'])) ?> bằng ví?">Thanh toán</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($r['status'] === 'PENDING'): ?>
                                    <form action="/sinh-vien/thu-tuc/yeu-cau/<?= (int) $r['id'] ?>/huy" method="post" class="d-inline">
                                        <?= Csrf::field() ?>
                                        <button type="submit" class="btn btn-sm mingu-btn-outline rounded-pill px-3"
                                                data-confirm="Hủy yêu cầu thủ tục #<?= (int) $r['id'] ?>? Nếu đã thanh toán lệ phí sẽ được hoàn vào ví.">Hủy</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
