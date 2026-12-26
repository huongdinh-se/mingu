<?php
declare(strict_types=1);
use App\Core\Csrf;
/** @var array<string, mixed> $procedure */
/** @var array<string, mixed> $currentUser */
$fee = (float) ($procedure['fee'] ?? 0);
$deadlineDays = (int) ($procedure['fee_payment_deadline'] ?? 3);
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <div class="small text-muted mb-1"><a href="/sinh-vien/thu-tuc" class="text-decoration-none text-muted">Thủ tục</a> / Gửi yêu cầu thủ tục</div>
        <h1 class="h4 fw-bold mb-1"><?= e($procedure['name']) ?></h1>
        <p class="text-secondary small mb-2"><?= e($procedure['description']) ?></p>
        <div class="d-flex flex-wrap gap-2">
            <span class="mingu-badge <?= $fee > 0 ? 'badge-soft-danger' : 'badge-soft-success' ?>">
                Lệ phí: <?= $fee > 0 ? e(format_vnd($fee)) : 'Miễn phí' ?>
            </span>
            <?php if ($fee > 0): ?>
                <span class="mingu-badge badge-soft-warning">
                    Hạn thanh toán: <?= $deadlineDays ?> ngày
                </span>
            <?php endif; ?>
        </div>
    </div>
    <?php if (!empty($procedure['form_file_url'])): ?>
        <a href="<?= e($procedure['form_file_url']) ?>" target="_blank" rel="noopener" class="btn mingu-btn-outline mingu-btn-pill btn-sm px-3">
            <i class="bi bi-download me-1"></i>Tải biểu mẫu
        </a>
    <?php endif; ?>
</div>

<?php if ($fee > 0): ?>
    <div class="mingu-bento-panel py-2 px-3 d-flex align-items-center gap-2 small mb-3" style="border-radius:14px;">
        <i class="bi bi-info-circle-fill text-primary flex-shrink-0"></i>
        <span>Thủ tục này có lệ phí <strong><?= e(format_vnd($fee)) ?></strong>. Khi gửi yêu cầu, hệ thống sẽ tạo hóa đơn ngay. Yêu cầu chỉ xuất hiện trong danh sách việc của quản lý <strong>sau khi thanh toán xong</strong>.</span>
    </div>
<?php endif; ?>

<form action="/sinh-vien/thu-tuc/<?= (int) $procedure['id'] ?>" method="post" enctype="multipart/form-data">
    <?= Csrf::field() ?>
    <div class="mingu-white-box mb-3">
        <h6 class="fw-bold mb-3">Thông tin yêu cầu</h6>
        <div class="row g-3 align-items-start">
            <div class="col-lg-7">
                <label for="content" class="form-label small fw-semibold mb-1">Nội dung chi tiết yêu cầu <span class="text-danger">*</span></label>
                <textarea name="content" id="content" rows="4" class="form-control form-control-sm rounded-3" placeholder="Trình bày rõ lý do và thông tin cần xử lý..." required></textarea>
            </div>
            <div class="col-lg-5">
                <label for="attachment" class="form-label small fw-semibold mb-1">Tệp đính kèm (PDF/DOC/DOCX/JPG/PNG)</label>
                <input type="file" name="attachment" id="attachment" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="form-control form-control-sm rounded-3 mb-2">
                <div class="small text-muted">Tải lên biểu mẫu đã điền thông tin và ký xác nhận (nếu có).</div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
        <div class="small text-muted">
            <?php if ($fee > 0): ?>
                Lệ phí: <strong><?= e(format_vnd($fee)) ?></strong> • Hạn thanh toán: <?= $deadlineDays ?> ngày kể từ khi gửi • Thanh toán từ Ví sinh viên
            <?php else: ?>
                Thủ tục miễn phí • Yêu cầu sẽ chuyển thẳng đến danh sách việc của quản lý
            <?php endif; ?>
        </div>
        <div class="d-flex gap-2">
            <a href="/sinh-vien/thu-tuc" class="btn mingu-btn-outline mingu-btn-pill btn-sm px-4">Quay lại</a>
            <button type="submit" class="btn mingu-btn-navy mingu-btn-pill btn-sm px-4">
                <?= $fee > 0 ? 'Gửi yêu cầu (Lệ phí: ' . e(format_vnd($fee)) . ')' : 'Gửi yêu cầu' ?>
            </button>
        </div>
    </div>
</form>
