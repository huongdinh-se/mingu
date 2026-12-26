<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;

?>
<div class="mb-4">
    <div class="small text-muted mb-1">Khu vực quản lý / Hồ sơ thủ tục</div>
    <h1 class="h3 fw-bold mb-1">Quản lý thủ tục &amp; Xử lý yêu cầu</h1>
    <p class="text-secondary mb-0">Đăng/cập nhật thủ tục kèm lệ phí, biểu mẫu và xử lý các yêu cầu hợp lệ (đã thanh toán lệ phí nếu có).</p>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Đăng thủ tục mới</h5>
            <form action="/quan-ly/thu-tuc/luu" method="post" enctype="multipart/form-data">
                <?= Csrf::field() ?>
                <div class="mb-2">
                    <label for="procName" class="form-label small fw-semibold">Tên thủ tục <span class="mingu-text-strong">*</span></label>
                    <input type="text" id="procName" name="name" class="form-control form-control-sm mingu-rounded" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-sm-6">
                        <label for="procType" class="form-label small fw-semibold">Loại thủ tục <span class="mingu-text-strong">*</span></label>
                        <input type="text" id="procType" name="procedure_type" class="form-control form-control-sm mingu-rounded" placeholder="Xác nhận, Học vụ..." required>
                    </div>
                    <div class="col-sm-6">
                        <label for="procStatus" class="form-label small fw-semibold">Trạng thái</label>
                        <select id="procStatus" name="status" class="form-select form-select-sm mingu-rounded">
                            <option value="ACTIVE">Đang áp dụng</option>
                            <option value="STOPPED">Đã dừng</option>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-sm-6">
                        <label for="procFee" class="form-label small fw-semibold">Lệ phí (đ, 0 = miễn phí)</label>
                        <input type="number" id="procFee" name="fee" min="0" step="1000" value="0" class="form-control form-control-sm mingu-rounded">
                    </div>
                    <div class="col-sm-6">
                        <label for="procFeeDeadline" class="form-label small fw-semibold">Hạn thanh toán (ngày)</label>
                        <input type="number" id="procFeeDeadline" name="fee_payment_deadline" min="1" value="3" class="form-control form-control-sm mingu-rounded">
                    </div>
                </div>
                <div class="mb-2">
                    <label for="procDesc" class="form-label small fw-semibold">Mô tả <span class="mingu-text-strong">*</span></label>
                    <textarea id="procDesc" name="description" rows="3" class="form-control form-control-sm mingu-rounded" required></textarea>
                </div>
                <div class="mb-3">
                    <label for="procFormFile" class="form-label small fw-semibold">Biểu mẫu tải về (PDF/DOCX/ảnh)</label>
                    <input type="file" id="procFormFile" name="form_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="form-control form-control-sm mingu-rounded">
                </div>
                <button type="submit" class="btn mingu-btn-navy mingu-btn-pill btn-sm px-4 w-100">Đăng thủ tục</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <h5 class="fw-bold mb-2">Danh sách thủ tục (<?= count($procedures) ?>)</h5>
        <div class="mingu-table-wrap">
            <table class="table mingu-table">
                <thead><tr><th>Thủ tục</th><th>Lệ phí</th><th>Trạng thái</th><th class="text-end">Đổi trạng thái</th></tr></thead>
                <tbody>
                    <?php foreach ($procedures as $p): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($p['name']) ?></div>
                                <div class="small text-muted"><?= e($p['procedure_type']) ?></div>
                            </td>
                            <td><?= (float) $p['fee'] > 0 ? e(format_vnd($p['fee'])) : 'Miễn phí' ?></td>
                            <td><span class="mingu-badge <?= e(Labels::badgeClass($p['status'])) ?>"><?= e(Labels::get('procedure_status', $p['status'])) ?></span></td>
                            <td class="text-end">
                                <form action="/quan-ly/thu-tuc/luu" method="post" class="d-inline">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                    <input type="hidden" name="name" value="<?= e($p['name']) ?>">
                                    <input type="hidden" name="procedure_type" value="<?= e($p['procedure_type']) ?>">
                                    <input type="hidden" name="description" value="<?= e($p['description']) ?>">
                                    <input type="hidden" name="fee" value="<?= e($p['fee']) ?>">
                                    <input type="hidden" name="fee_payment_deadline" value="<?= e($p['fee_payment_deadline'] ?? '') ?>">
                                    <input type="hidden" name="status" value="<?= $p['status'] === 'ACTIVE' ? 'STOPPED' : 'ACTIVE' ?>">
                                    <button type="submit" class="btn btn-sm mingu-btn-outline rounded-pill px-3">
                                        <?= $p['status'] === 'ACTIVE' ? 'Dừng' : 'Mở lại' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="h5 fw-bold mb-0">Yêu cầu thủ tục cần xử lý</h2>
    <form method="get" action="/quan-ly/thu-tuc" class="d-flex gap-2">
        <label for="managerProcStatusFilter" class="visually-hidden">Lọc theo trạng thái yêu cầu</label>
        <select id="managerProcStatusFilter" name="status" class="form-select form-select-sm rounded-pill" onchange="this.form.submit()">
            <option value="">Tất cả trạng thái</option>
            <option value="PENDING" <?= $status === 'PENDING' ? 'selected' : '' ?>>Chờ tiếp nhận</option>
            <option value="PROCESSING" <?= $status === 'PROCESSING' ? 'selected' : '' ?>>Đang xử lý</option>
            <option value="COMPLETED" <?= $status === 'COMPLETED' ? 'selected' : '' ?>>Hoàn thành</option>
            <option value="REJECTED" <?= $status === 'REJECTED' ? 'selected' : '' ?>>Từ chối</option>
        </select>
    </form>
</div>
<div class="mingu-table-wrap">
    <table class="table mingu-table">
        <thead><tr><th>Mã</th><th>Sinh viên</th><th>Thủ tục &amp; Nội dung</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
        <tbody>
            <?php if (empty($requests)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Chưa có yêu cầu thủ tục nào đủ điều kiện xử lý.</td></tr>
            <?php else: ?>
                <?php foreach ($requests as $r): ?>
                    <tr>
                        <td class="fw-semibold">#<?= (int) $r['id'] ?></td>
                        <td><div class="fw-medium"><?= e($r['student_name']) ?></div><div class="small text-muted"><?= e($r['student_email']) ?></div></td>
                        <td>
                            <div class="fw-semibold"><?= e($r['procedure_name']) ?></div>
                            <div class="small text-muted"><?= e($r['content']) ?></div>
                            <?php if (!empty($r['attachment_url'])): ?>
                                <a href="<?= e($r['attachment_url']) ?>" target="_blank" rel="noopener" class="small">Xem tệp đính kèm</a>
                            <?php endif; ?>
                        </td>
                        <td><span class="mingu-badge <?= e(Labels::badgeClass($r['status'])) ?>"><?= e(Labels::get('procedure_request_status', $r['status'])) ?></span></td>
                        <td class="text-end">
                            <?php if ($r['status'] === 'PENDING'): ?>
                                <form action="/quan-ly/thu-tuc/yeu-cau/<?= (int) $r['id'] ?>/xu-ly" method="post" class="d-inline">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="action" value="start">
                                    <button type="submit" class="btn btn-sm mingu-btn-dark mingu-btn-pill px-3">Bắt đầu xử lý</button>
                                </form>
                            <?php elseif ($r['status'] === 'PROCESSING'): ?>
                                <div class="d-flex flex-column gap-1 align-items-end">
                                    <form action="/quan-ly/thu-tuc/yeu-cau/<?= (int) $r['id'] ?>/xu-ly" method="post" class="d-inline">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="complete">
                                        <button type="submit" class="btn btn-sm mingu-btn-dark rounded-pill px-3">Hoàn thành</button>
                                    </form>
                                    <form action="/quan-ly/thu-tuc/yeu-cau/<?= (int) $r['id'] ?>/xu-ly" method="post" class="d-inline-flex gap-1">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="reject">
                                        <input type="text" name="reject_reason" aria-label="Lý do từ chối yêu cầu #<?= (int) $r['id'] ?>" class="form-control form-control-sm rounded-pill mingu-w-150" placeholder="Lý do từ chối" required>
                                        <button type="submit" class="btn btn-sm mingu-btn-outline rounded-pill px-2">Từ chối</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="small text-muted"><?= e($r['reject_reason'] ?: '—') ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
