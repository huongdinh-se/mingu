<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
/** @var array<string, mixed> $material */
/** @var array<int, array<string, mixed>> $reviews */
/** @var bool $hasAccess */
/** @var bool $hasFine */
?>
<div class="mb-3">
    <div class="small text-muted mb-1"><a href="/sinh-vien/thu-vien" class="text-decoration-none text-muted">Thư viện</a> / Chi tiết tài liệu</div>
    <h1 class="h3 fw-bold mb-1"><?= e($material['title']) ?></h1>
    <div class="d-flex flex-wrap gap-2">
        <span class="mingu-badge <?= $material['material_type'] === 'print' ? 'badge-soft-info' : 'badge-soft-success' ?>"><?= $material['material_type'] === 'print' ? 'Bản in' : 'Bản điện tử' ?></span>
        <span class="mingu-badge badge-soft-neutral"><?= e(Labels::get('material_category', $material['category'])) ?></span>
        <span class="mingu-badge badge-soft-neutral"><?= e(Labels::get('material_language', $material['language'])) ?></span>
        <span class="mingu-badge <?= e(Labels::badgeClass($material['status'])) ?>"><?= e(Labels::get('material_status', $material['status'])) ?></span>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7 d-flex flex-column gap-4">
        <div class="mingu-card">
            <p><?= nl2br(e($material['description'])) ?></p>
            <div class="row g-2 small text-secondary bg-light p-3 rounded-3 border">
                <div class="col-md-6"><strong>Tác giả:</strong> <?= e($material['author'] ?: '—') ?></div>
                <div class="col-md-6"><strong>NXB:</strong> <?= e($material['publisher'] ?: '—') ?></div>
                <div class="col-md-6"><strong>Năm XB:</strong> <?= e($material['publication_year'] ?: '—') ?></div>
                <div class="col-md-6"><strong>ISBN:</strong> <?= e($material['isbn'] ?: '—') ?></div>
                <?php if ($material['material_type'] === 'print'): ?>
                    <div class="col-md-6"><strong>Vị trí kệ:</strong> <?= e($material['shelf_location'] ?: '—') ?></div>
                    <div class="col-md-6"><strong>Số bản còn:</strong> <?= (int) $material['available_copies'] ?> (<?= e(Labels::get('print_condition', $material['print_condition'])) ?>)</div>
                <?php else: ?>
                    <div class="col-md-6"><strong>Quyền truy cập:</strong> <?= e(Labels::get('access_type', $material['access_type'])) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Đánh giá tài liệu (<?= count($reviews) ?>)</h5>
            <form action="/sinh-vien/thu-vien/<?= (int) $material['id'] ?>/danh-gia" method="post" class="mb-4 pb-3 border-bottom">
                <?= Csrf::field() ?>
                <div class="row g-2 mb-2">
                    <div class="col-sm-4">
                        <select name="rating" class="form-select form-select-sm rounded-3">
                            <option value="5">5 sao</option><option value="4">4 sao</option><option value="3">3 sao</option><option value="2">2 sao</option><option value="1">1 sao</option>
                        </select>
                    </div>
                    <div class="col-sm-8"><input type="text" name="content" class="form-control form-control-sm rounded-3" placeholder="Nhận xét về tài liệu..." required></div>
                </div>
                <button type="submit" class="btn mingu-btn-dark mingu-btn-pill btn-sm px-4">Gửi đánh giá</button>
            </form>
            <?php if (empty($reviews)): ?>
                <p class="small text-muted mb-0">Chưa có đánh giá nào.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($reviews as $rv): ?>
                        <div class="border-bottom pb-2">
                            <div class="d-flex justify-content-between"><strong class="small"><?= e($rv['student_name']) ?></strong><span class="text-warning small"><?= str_repeat('★', (int) $rv['rating']) ?></span></div>
                            <div class="small text-secondary"><?= e($rv['content']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="mingu-card">
            <?php if ($material['material_type'] === 'print'): ?>
                <h5 class="fw-bold mb-2">Mượn sách in</h5>
                <?php if ($hasFine): ?>
                    <div class="alert alert-danger small rounded-3">Bạn đang có hóa đơn phạt chưa thanh toán.</div>
                <?php elseif ((int) $material['available_copies'] > 0 && $material['status'] === 'AVAILABLE'): ?>
                    <form action="/sinh-vien/thu-vien/phieu-muon" method="post">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="material_ids[]" value="<?= (int) $material['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Hạn trả</label>
                            <input type="date" name="due_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" class="form-control form-control-sm rounded-3" required>
                        </div>
                        <button type="submit" class="btn mingu-btn-navy mingu-btn-pill w-100">Tạo phiếu mượn cuốn này</button>
                    </form>
                <?php else: ?>
                    <p class="small text-muted mb-0">Sách hiện đã hết bản hoặc ngừng khả dụng.</p>
                <?php endif; ?>
            <?php else: ?>
                <h5 class="fw-bold mb-2">Truy cập tài liệu điện tử</h5>
                <?php if ($hasAccess): ?>
                    <a href="<?= e($material['file_url']) ?>" target="_blank" rel="noopener" class="btn mingu-btn-navy mingu-btn-pill w-100">
                        <i class="bi bi-file-earmark-arrow-down me-1"></i>Mở / Tải tài liệu
                    </a>
                <?php else: ?>
                    <p class="small text-muted">Tài liệu cần quyền truy cập. Yêu cầu quá 2 ngày chưa xử lý sẽ tự hết hạn.</p>
                    <form action="/sinh-vien/thu-vien/<?= (int) $material['id'] ?>/muon-dien-tu" method="post">
                        <?= Csrf::field() ?>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Lý do mượn *</label>
                            <textarea name="reason" rows="3" class="form-control form-control-sm rounded-3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Số ngày mượn *</label>
                            <input type="number" name="borrow_days" min="1" max="30" value="7" class="form-control form-control-sm rounded-3" required>
                        </div>
                        <button type="submit" class="btn mingu-btn-navy mingu-btn-pill w-100">Gửi yêu cầu mượn</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
