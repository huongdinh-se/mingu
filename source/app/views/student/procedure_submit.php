<?php
declare(strict_types=1);
use App\Core\Csrf;
/** @var array<string, mixed> $procedure */
/** @var array<string, mixed> $currentUser */
$fee = (float) ($procedure['fee'] ?? 0);
?>
<div class="mb-3">
    <div class="small text-muted mb-1"><a href="/sinh-vien/thu-tuc" class="text-decoration-none text-muted">Thủ tục</a> / Gửi yêu cầu thủ tục</div>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h1 class="h3 fw-bold mb-1"><?= e($procedure['name']) ?></h1>
            <p class="text-secondary mb-2"><?= e($procedure['description']) ?></p>
            <div class="d-flex flex-wrap gap-2">
                <span class="mingu-badge <?= $fee > 0 ? 'badge-soft-danger' : 'badge-soft-success' ?>">
                    Lệ phí: <?= $fee > 0 ? e(format_vnd($fee)) : 'Miễn phí' ?>
                </span>
                <?php if ($fee > 0): ?>
                    <span class="mingu-badge badge-soft-warning">
                        Hạn thanh toán: <?= (int) ($procedure['fee_payment_deadline'] ?? 3) ?> ngày
                    </span>
                <?php endif; ?>
            </div>
        </div>
        <?php if (!empty($procedure['form_file_url'])): ?>
            <a href="<?= e($procedure['form_file_url']) ?>" target="_blank" rel="noopener" class="btn mingu-btn-outline mingu-btn-pill">
                <i class="bi bi-download me-1"></i>Tải biểu mẫu
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($fee > 0): ?>
    <div class="alert alert-info d-flex align-items-center gap-2 rounded-3 small mb-4">
        <i class="bi bi-info-circle-fill"></i>
        <span>Thủ tục này có lệ phí <strong><?= e(format_vnd($fee)) ?></strong>. Khi gửi yêu cầu, hệ thống sẽ tạo hóa đơn ngay. Yêu cầu chỉ xuất hiện trong danh sách việc của quản lý <strong>sau khi thanh toán xong</strong>.</span>
    </div>
<?php endif; ?>

<div class="mingu-card">
    <h5 class="fw-bold mb-3">Thông tin yêu cầu</h5>
    <form action="/sinh-vien/thu-tuc/<?= (int) $procedure['id'] ?>" method="post" enctype="multipart/form-data">
        <?= Csrf::field() ?>
        <div class="row g-3 mb-3 small text-secondary bg-light p-3 rounded-3 border">
            <div class="col-md-4"><strong>Họ tên:</strong> <?= e($currentUser['full_name'] ?? '') ?></div>
            <div class="col-md-4"><strong>Lớp:</strong> <?= e($currentUser['class_name'] ?? '—') ?></div>
            <div class="col-md-4"><strong>Email:</strong> <?= e($currentUser['vku_email'] ?? '') ?></div>
        </div>
        <div class="mb-3">
            <label for="content" class="form-label fw-semibold">Nội dung chi tiết yêu cầu <span class="text-danger">*</span></label>
            <textarea name="content" id="content" rows="5" class="form-control rounded-3" placeholder="Trình bày rõ lý do và thông tin cần xử lý..." required></textarea>
        </div>
        <div class="mb-4">
            <label for="attachment" class="form-label fw-semibold">Tệp đính kèm (PDF/DOC/DOCX/JPG/PNG)</label>
            <input type="file" name="attachment" id="attachment" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="form-control rounded-3">
        </div>
        <div class="d-flex flex-wrap justify-content-end gap-2">
            <a href="/sinh-vien/thu-tuc" class="btn mingu-btn-outline mingu-btn-pill px-4">Quay lại</a>
            <button type="submit" class="btn mingu-btn-navy mingu-btn-pill px-4">
                <?= $fee > 0 ? 'Gửi yêu cầu (Lệ phí: ' . e(format_vnd($fee)) . ')' : 'Gửi yêu cầu' ?>
            </button>
        </div>
    </form>
</div>
