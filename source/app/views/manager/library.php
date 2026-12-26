<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
use App\Services\LibraryService;
/** @var array<int, array<string, mixed>> $materials */
/** @var array<int, array<string, mixed>> $borrowSlips */
/** @var array<int, array<string, mixed>> $ebookRequests */
/** @var array<int, array<string, mixed>> $contributions */
?>
<div class="mb-4">
    <div class="small text-muted mb-1">Khu vực quản lý / Thư viện</div>
    <h1 class="h3 fw-bold mb-1">Quản lý thư viện</h1>
    <p class="text-secondary mb-0">Quản lý tài liệu, duyệt phiếu mượn sách in, lập phiếu trả (kèm phạt), duyệt tài liệu điện tử &amp; đóng góp.</p>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Thêm tài liệu mới</h5>
            <form action="/quan-ly/thu-vien/tai-lieu" method="post" enctype="multipart/form-data">
                <?= Csrf::field() ?>
                <div class="mb-2"><input type="text" name="title" class="form-control form-control-sm rounded-3" placeholder="Tên tài liệu *" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <select name="material_type" class="form-select form-select-sm rounded-3">
                            <option value="print">Bản in</option>
                            <option value="electronic">Bản điện tử</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <select name="access_type" class="form-select form-select-sm rounded-3">
                            <option value="FREE">Đọc miễn phí</option>
                            <option value="RESTRICTED">Cần quyền truy cập</option>
                        </select>
                    </div>
                </div>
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
                <div class="row g-2 mb-2">
                    <div class="col-6"><input type="text" name="author" class="form-control form-control-sm rounded-3" placeholder="Tác giả"></div>
                    <div class="col-6"><input type="text" name="shelf_location" class="form-control form-control-sm rounded-3" placeholder="Vị trí kệ (bản in)"></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><input type="number" name="available_copies" min="0" value="3" class="form-control form-control-sm rounded-3" placeholder="Số bản"></div>
                    <div class="col-6"><input type="number" name="publication_year" value="2026" class="form-control form-control-sm rounded-3" placeholder="Năm XB"></div>
                </div>
                <div class="mb-2"><textarea name="description" rows="2" class="form-control form-control-sm rounded-3" placeholder="Mô tả *" required></textarea></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Ảnh bìa (tùy chọn)</label><input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm rounded-3"></div>
                <div class="mb-2"><input type="url" name="cover_image_url" class="form-control form-control-sm rounded-3" placeholder="Hoặc dán URL ảnh bìa"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Tệp (bắt buộc với bản điện tử)</label><input type="file" name="file" accept=".pdf,.doc,.docx" class="form-control form-control-sm rounded-3"></div>
                <button type="submit" class="btn mingu-btn-navy mingu-btn-pill btn-sm w-100">Thêm tài liệu</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <h5 class="fw-bold mb-2">Kho tài liệu (<?= count($materials) ?>)</h5>
        <div class="mingu-table-wrap">
            <table class="table mingu-table">
                <thead><tr><th>Tài liệu</th><th>Loại</th><th>Bản / Quyền</th><th>Trạng thái</th></tr></thead>
                <tbody>
                    <?php foreach ($materials as $m): ?>
                        <tr>
                            <td class="small fw-semibold"><?= e($m['title']) ?></td>
                            <td class="small"><?= $m['material_type'] === 'print' ? 'Bản in' : 'Điện tử' ?></td>
                            <td class="small"><?= $m['material_type'] === 'print' ? (int) $m['available_copies'] . ' bản' : e(Labels::get('access_type', $m['access_type'])) ?></td>
                            <td><span class="mingu-badge <?= e(Labels::badgeClass($m['status'])) ?>"><?= e(Labels::get('material_status', $m['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<h2 class="h5 fw-bold mb-2">Phiếu mượn sách in &amp; Lập phiếu trả</h2>
<div class="mingu-table-wrap mb-4">
    <table class="table mingu-table">
        <thead><tr><th>Mã</th><th>Sinh viên</th><th>Sách &amp; Hạn trả</th><th>Trạng thái</th><th class="text-end">Xử lý</th></tr></thead>
        <tbody>
            <?php if (empty($borrowSlips)): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">Chưa có phiếu mượn nào.</td></tr>
            <?php else: ?>
                <?php foreach ($borrowSlips as $bs): ?>
                    <tr>
                        <td class="fw-semibold">#<?= (int) $bs['id'] ?></td>
                        <td class="small"><div class="fw-semibold"><?= e($bs['student_name']) ?></div><div class="text-muted"><?= e($bs['student_email']) ?></div></td>
                        <td class="small">
                            <?php foreach ($bs['items'] as $it): ?><div>• <?= e($it['title']) ?></div><?php endforeach; ?>
                            <div class="text-muted">Hạn: <?= e(format_date($bs['due_date'])) ?></div>
                        </td>
                        <td><span class="mingu-badge <?= e(Labels::badgeClass($bs['status'])) ?>"><?= e(Labels::get('borrow_slip_status', $bs['status'])) ?></span></td>
                        <td class="text-end">
                            <?php if ($bs['status'] === 'PENDING'): ?>
                                <div class="d-inline-flex gap-1">
                                    <form action="/quan-ly/thu-vien/phieu-muon/<?= (int) $bs['id'] ?>/duyet" method="post" class="d-inline">
                                        <?= Csrf::field() ?><input type="hidden" name="decision" value="approve">
                                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">Duyệt</button>
                                    </form>
                                    <form action="/quan-ly/thu-vien/phieu-muon/<?= (int) $bs['id'] ?>/duyet" method="post" class="d-inline">
                                        <?= Csrf::field() ?><input type="hidden" name="decision" value="reject">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2">Từ chối</button>
                                    </form>
                                </div>
                            <?php elseif (in_array($bs['status'], ['BORROWING', 'OVERDUE'], true)): ?>
                                <form action="/quan-ly/thu-vien/phieu-muon/<?= (int) $bs['id'] ?>/tra" method="post" class="text-start d-inline-block" style="min-width:280px;">
                                    <?= Csrf::field() ?>
                                    <?php foreach ($bs['items'] as $it): ?>
                                        <div class="border rounded-2 p-2 mb-1 bg-light small">
                                            <div class="fw-semibold mb-1"><?= e($it['title']) ?></div>
                                            <div class="d-flex gap-1">
                                                <select name="items[<?= (int) $it['id'] ?>][condition]" class="form-select form-select-sm">
                                                    <option value="GOOD">Tốt</option>
                                                    <option value="DAMAGED">Hư hỏng</option>
                                                    <option value="LOST">Mất</option>
                                                </select>
                                                <input type="number" name="items[<?= (int) $it['id'] ?>][penalty_amount]" min="0" step="1000" value="0" class="form-control form-control-sm" placeholder="Phạt (đ)">
                                            </div>
                                            <input type="text" name="items[<?= (int) $it['id'] ?>][penalty_reason]" class="form-control form-control-sm mt-1" placeholder="Lý do phạt (nếu có)">
                                        </div>
                                    <?php endforeach; ?>
                                    <button type="submit" class="btn btn-sm mingu-btn-navy mingu-btn-pill w-100 mt-1">Lập phiếu trả</button>
                                </form>
                            <?php else: ?>
                                <span class="small text-muted"><?= !empty($bs['fine_amount']) ? 'Phạt ' . e(format_vnd($bs['fine_amount'])) : '—' ?></span>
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
                <thead><tr><th>SV / Tài liệu</th><th>Trạng thái</th><th class="text-end">Xử lý</th></tr></thead>
                <tbody>
                    <?php if (empty($ebookRequests)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">Chưa có yêu cầu nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($ebookRequests as $er): ?>
                            <tr>
                                <td class="small"><strong><?= e($er['student_name']) ?></strong> — <?= e($er['title']) ?> (<?= (int) $er['borrow_days'] ?> ngày)<div class="text-muted"><?= e($er['reason']) ?></div></td>
                                <td><span class="mingu-badge <?= e(Labels::badgeClass($er['status'])) ?>"><?= e(Labels::get('ebook_request_status', $er['status'])) ?></span></td>
                                <td class="text-end">
                                    <?php if ($er['status'] === 'PENDING'): ?>
                                        <form action="/quan-ly/thu-vien/dien-tu/<?= (int) $er['id'] ?>/duyet" method="post" class="d-inline">
                                            <?= Csrf::field() ?><input type="hidden" name="decision" value="approve">
                                            <button type="submit" class="btn btn-sm btn-success rounded-pill px-2">Duyệt</button>
                                        </form>
                                        <form action="/quan-ly/thu-vien/dien-tu/<?= (int) $er['id'] ?>/duyet" method="post" class="d-inline">
                                            <?= Csrf::field() ?><input type="hidden" name="decision" value="reject">
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2">Từ chối</button>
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
    <div class="col-lg-6">
        <h2 class="h5 fw-bold mb-2">Duyệt tài liệu đóng góp</h2>
        <div class="mingu-table-wrap">
            <table class="table mingu-table">
                <thead><tr><th>Tài liệu / SV</th><th>Trạng thái</th><th class="text-end">Xử lý</th></tr></thead>
                <tbody>
                    <?php if (empty($contributions)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">Chưa có đóng góp nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($contributions as $mc): ?>
                            <tr>
                                <td class="small"><strong><?= e($mc['title']) ?></strong><div class="text-muted"><?= e($mc['student_name']) ?> • <a href="<?= e($mc['file_url']) ?>" target="_blank" rel="noopener">Tệp</a></div></td>
                                <td><span class="mingu-badge <?= e(Labels::badgeClass($mc['status'])) ?>"><?= e(Labels::get('approval_status', $mc['status'])) ?></span></td>
                                <td class="text-end">
                                    <?php if ($mc['status'] === 'PENDING'): ?>
                                        <form action="/quan-ly/thu-vien/dong-gop/<?= (int) $mc['id'] ?>/duyet" method="post" class="d-inline">
                                            <?= Csrf::field() ?><input type="hidden" name="decision" value="approve">
                                            <button type="submit" class="btn btn-sm btn-success rounded-pill px-2">Duyệt</button>
                                        </form>
                                        <form action="/quan-ly/thu-vien/dong-gop/<?= (int) $mc['id'] ?>/duyet" method="post" class="d-inline">
                                            <?= Csrf::field() ?><input type="hidden" name="decision" value="reject">
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2">Từ chối</button>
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
</div>
