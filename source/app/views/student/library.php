<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
use App\Services\LibraryService;
/** @var array<int, array<string, mixed>> $materials */
/** @var array<int, array<string, mixed>> $availableBooks */
/** @var array<int, array<string, mixed>> $borrowSlips */
/** @var array<int, array<string, mixed>> $ebookRequests */
/** @var array<int, array<string, mixed>> $contributions */
/** @var bool $hasFine */
/** @var array<string, string> $filters */
?>
<div class="mb-4">
    <div class="small text-muted mb-1">Sinh viên / Thư viện</div>
    <h1 class="h3 fw-bold mb-1">Danh mục thư viện</h1>
    <p class="text-secondary mb-0">Tra cứu tài liệu bản in &amp; điện tử, lập phiếu mượn nhiều cuốn và đóng góp học liệu.</p>
</div>

<?php if ($hasFine): ?>
    <div class="alert alert-danger d-flex justify-content-between align-items-center flex-wrap gap-2 rounded-3 small mb-4">
        <span><i class="bi bi-exclamation-triangle-fill me-1"></i>Bạn đang có <strong>hóa đơn phạt thư viện chưa thanh toán</strong> nên tạm thời không thể mượn thêm sách in.</span>
        <a href="/sinh-vien/hoa-don" class="btn btn-sm btn-danger rounded-pill px-3">Thanh toán ngay</a>
    </div>
<?php endif; ?>

<form method="get" action="/sinh-vien/thu-vien" class="row g-2 mb-4">
    <div class="col-md-4"><input type="text" name="q" class="form-control rounded-pill" placeholder="Tìm tên sách, tác giả, ISBN..." value="<?= e($filters['q'] ?? '') ?>"></div>
    <div class="col-md-2">
        <select name="type" class="form-select rounded-pill">
            <option value="">Tất cả loại</option>
            <option value="print" <?= ($filters['type'] ?? '') === 'print' ? 'selected' : '' ?>>Bản in</option>
            <option value="electronic" <?= ($filters['type'] ?? '') === 'electronic' ? 'selected' : '' ?>>Bản điện tử</option>
        </select>
    </div>
    <div class="col-md-2">
        <select name="category" class="form-select rounded-pill">
            <option value="">Thể loại</option>
            <?php foreach (LibraryService::CATEGORIES as $c): ?>
                <option value="<?= e($c) ?>" <?= ($filters['category'] ?? '') === $c ? 'selected' : '' ?>><?= e(Labels::get('material_category', $c)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="language" class="form-select rounded-pill">
            <option value="">Ngôn ngữ</option>
            <?php foreach (LibraryService::LANGUAGES as $l): ?>
                <option value="<?= e($l) ?>" <?= ($filters['language'] ?? '') === $l ? 'selected' : '' ?>><?= e(Labels::get('material_language', $l)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2"><button type="submit" class="btn mingu-btn-dark mingu-btn-pill w-100">Lọc</button></div>
</form>

<div class="row g-4 mb-5">
    <div class="col-lg-8">
        <div class="mingu-table-wrap">
            <table class="table mingu-table">
                <thead><tr><th>Tài liệu</th><th>Loại</th><th>Thể loại / NN</th><th>Thông tin</th><th class="text-end">Xem</th></tr></thead>
                <tbody>
                    <?php if (empty($materials)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Không tìm thấy tài liệu nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($materials as $m): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e($m['title']) ?></div>
                                    <div class="small text-muted"><?= e($m['author'] ?: 'Chưa rõ tác giả') ?></div>
                                </td>
                                <td>
                                    <span class="mingu-badge <?= $m['material_type'] === 'print' ? 'badge-soft-info' : 'badge-soft-success' ?>">
                                        <?= $m['material_type'] === 'print' ? 'Bản in' : 'Điện tử' ?>
                                    </span>
                                </td>
                                <td class="small"><?= e(Labels::get('material_category', $m['category'])) ?><div class="text-muted"><?= e(Labels::get('material_language', $m['language'])) ?></div></td>
                                <td class="small">
                                    <?php if ($m['material_type'] === 'print'): ?>
                                        Còn <strong><?= (int) $m['available_copies'] ?></strong> bản • Kệ <?= e($m['shelf_location'] ?: '—') ?>
                                    <?php else: ?>
                                        <span class="mingu-badge <?= e(Labels::badgeClass($m['access_type'])) ?>"><?= e(Labels::get('access_type', $m['access_type'])) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end"><a href="/sinh-vien/thu-vien/<?= (int) $m['id'] ?>" class="btn btn-sm mingu-btn-outline rounded-pill px-3">Chi tiết</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-4 d-flex flex-column gap-4">
        <div class="mingu-card">
            <h5 class="fw-bold mb-2">Lập phiếu mượn sách in</h5>
            <p class="small text-muted mb-3">Chọn nhiều cuốn sách và hạn trả. Số bản được trừ ngay khi tạo phiếu.</p>
            <form action="/sinh-vien/thu-vien/phieu-muon" method="post">
                <?= Csrf::field() ?>
                <div class="mb-2 d-flex flex-column gap-1" style="max-height:180px;overflow-y:auto;">
                    <?php if (empty($availableBooks)): ?>
                        <div class="small text-muted">Hiện không có sách in còn bản.</div>
                    <?php else: ?>
                        <?php foreach ($availableBooks as $b): ?>
                            <label class="form-check small border rounded-3 px-3 py-2 bg-light">
                                <input class="form-check-input me-2" type="checkbox" name="material_ids[]" value="<?= (int) $b['id'] ?>" <?= $hasFine ? 'disabled' : '' ?>>
                                <strong><?= e($b['title']) ?></strong> <span class="text-muted">(Còn <?= (int) $b['available_copies'] ?>)</span>
                            </label>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Hạn trả <span class="text-danger">*</span></label>
                    <input type="date" name="due_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" class="form-control form-control-sm rounded-3" <?= $hasFine ? 'disabled' : '' ?> required>
                </div>
                <button type="submit" class="btn mingu-btn-navy mingu-btn-pill btn-sm w-100" <?= $hasFine || empty($availableBooks) ? 'disabled' : '' ?>>Tạo phiếu mượn</button>
            </form>
        </div>

        <div class="mingu-card">
            <h5 class="fw-bold mb-2">Đóng góp tài liệu</h5>
            <form action="/sinh-vien/thu-vien/dong-gop" method="post" enctype="multipart/form-data">
                <?= Csrf::field() ?>
                <div class="mb-2"><input type="text" name="title" class="form-control form-control-sm rounded-3" placeholder="Tên tài liệu *" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <select name="category" class="form-select form-select-sm rounded-3">
                            <?php foreach (LibraryService::CATEGORIES as $c): ?><option value="<?= e($c) ?>"><?= e(Labels::get('material_category', $c)) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <select name="language" class="form-select form-select-sm rounded-3">
                            <?php foreach (LibraryService::LANGUAGES as $l): ?><option value="<?= e($l) ?>"><?= e(Labels::get('material_language', $l)) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-2"><textarea name="description" rows="2" class="form-control form-control-sm rounded-3" placeholder="Mô tả ngắn *" required></textarea></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Ảnh bìa (tùy chọn)</label><input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm rounded-3"></div>
                <div class="mb-2"><input type="url" name="cover_image_url" class="form-control form-control-sm rounded-3" placeholder="Hoặc dán URL ảnh bìa"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Tệp tài liệu (PDF/DOCX) *</label><input type="file" name="file" accept=".pdf,.doc,.docx" class="form-control form-control-sm rounded-3" required></div>
                <button type="submit" class="btn mingu-btn-dark mingu-btn-pill btn-sm w-100">Gửi đóng góp</button>
            </form>
        </div>
    </div>
</div>

<h2 class="h5 fw-bold mb-2">Phiếu mượn sách in của tôi</h2>
<div class="mingu-table-wrap mb-4">
    <table class="table mingu-table">
        <thead><tr><th>Mã phiếu</th><th>Danh sách sách mượn</th><th>Số lượng</th><th>Hạn trả</th><th>Trạng thái</th><th>Phạt</th><th class="text-end">Thao tác</th></tr></thead>
        <tbody>
            <?php if (empty($borrowSlips)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Chưa có phiếu mượn nào.</td></tr>
            <?php else: ?>
                <?php foreach ($borrowSlips as $bs): ?>
                    <tr>
                        <td class="fw-semibold text-nowrap">#<?= (int) $bs['id'] ?></td>
                        <td class="small">
                            <?php foreach ($bs['items'] as $idx => $it): ?>
                                <div><span class="text-muted"><?= $idx + 1 ?>.</span> <?= e($it['title']) ?></div>
                            <?php endforeach; ?>
                        </td>
                        <td class="small text-nowrap"><?= count($bs['items']) ?> cuốn</td>
                        <td class="small text-muted text-nowrap"><?= e(format_date($bs['due_date'])) ?></td>
                        <td><span class="mingu-badge <?= e(Labels::badgeClass($bs['status'])) ?>"><?= e(Labels::get('borrow_slip_status', $bs['status'])) ?></span></td>
                        <td class="small"><?= !empty($bs['fine_amount']) ? e(format_vnd($bs['fine_amount'])) . ' (' . e(Labels::get('invoice_status', $bs['fine_status'])) . ')' : '—' ?></td>
                        <td class="text-end">
                            <?php if ($bs['status'] === 'PENDING'): ?>
                                <form action="/sinh-vien/thu-vien/phieu-muon/<?= (int) $bs['id'] ?>/huy" method="post" class="d-inline">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="btn btn-sm mingu-btn-navy rounded-pill px-3" data-confirm="Hủy phiếu mượn #<?= (int) $bs['id'] ?>?">Hủy phiếu</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <h2 class="h5 fw-bold mb-2">Yêu cầu mượn tài liệu điện tử</h2>
        <div class="mingu-table-wrap">
            <table class="table mingu-table">
                <thead><tr><th>Tài liệu</th><th>Số ngày</th><th>Trạng thái</th></tr></thead>
                <tbody>
                    <?php if (empty($ebookRequests)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">Chưa có yêu cầu nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($ebookRequests as $er): ?>
                            <tr>
                                <td class="small fw-medium"><?= e($er['title']) ?></td>
                                <td class="small"><?= (int) $er['borrow_days'] ?> ngày</td>
                                <td><span class="mingu-badge <?= e(Labels::badgeClass($er['status'])) ?>"><?= e(Labels::get('ebook_request_status', $er['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-6">
        <h2 class="h5 fw-bold mb-2">Đóng góp của tôi</h2>
        <div class="mingu-table-wrap">
            <table class="table mingu-table">
                <thead><tr><th>Tiêu đề</th><th>Thể loại</th><th>Trạng thái</th></tr></thead>
                <tbody>
                    <?php if (empty($contributions)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">Chưa có đóng góp nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($contributions as $mc): ?>
                            <tr>
                                <td class="small fw-medium"><?= e($mc['title']) ?></td>
                                <td class="small"><?= e(Labels::get('material_category', $mc['category'])) ?></td>
                                <td><span class="mingu-badge <?= e(Labels::badgeClass($mc['status'])) ?>"><?= e(Labels::get('approval_status', $mc['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
