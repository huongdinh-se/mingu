<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
/** @var array<int, array<string, mixed>> $prices */
/** @var array<int, array<string, mixed>> $rooms */
/** @var array<int, array<string, mixed>> $registrations */
/** @var array<string, mixed>|null $residence */
/** @var array<int, array<string, mixed>> $changeRequests */
/** @var bool $hasRoomDebt */
?>
<div class="mb-4">
    <div class="small text-muted mb-1">Sinh viên / Ký túc xá</div>
    <h1 class="h3 fw-bold mb-1">Đăng ký &amp; Lưu trú ký túc xá</h1>
    <p class="text-secondary mb-0">Thời lượng đăng ký cố định <strong>5 tháng/học kỳ</strong>. Tiền phòng = đơn giá/tháng × 5 tháng.</p>
</div>

<?php if ($hasRoomDebt): ?>
    <div class="alert alert-danger d-flex justify-content-between align-items-center flex-wrap gap-2 rounded-3 small mb-4">
        <span><i class="bi bi-exclamation-triangle-fill me-1"></i>Bạn đang có <strong>hóa đơn tiền phòng chưa thanh toán</strong> nên không thể đăng ký lưu trú mới.</span>
        <a href="/sinh-vien/hoa-don" class="btn btn-sm btn-danger rounded-pill px-3">Thanh toán ngay</a>
    </div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Biểu mẫu đăng ký lưu trú</h5>
            <form action="/sinh-vien/ky-tuc-xa/dang-ky" method="post">
                <?= Csrf::field() ?>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Học kỳ đăng ký *</label>
                    <input type="text" name="term" class="form-control form-control-sm rounded-3" value="Học kỳ 1 (2026-2027)" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Ngày bắt đầu lưu trú *</label>
                    <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm rounded-3" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Loại phòng &amp; Đơn giá/tháng *</label>
                    <select name="room_price_id" class="form-select form-select-sm rounded-3" required>
                        <?php foreach ($prices as $p): ?>
                            <option value="<?= (int) $p['id'] ?>">
                                <?= (int) $p['capacity'] ?> người • <?= $p['has_air_conditioning'] ? 'Có ĐH' : 'Không ĐH' ?> • <?= e(Labels::get('dorm_standard', $p['standard'])) ?> — <?= e(format_vnd($p['monthly_price'])) ?>/tháng (5T: <?= e(format_vnd((float) $p['monthly_price'] * 5)) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn mingu-btn-navy mingu-btn-pill btn-sm w-100" <?= $hasRoomDebt ? 'disabled' : '' ?>>Gửi đăng ký lưu trú</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="mingu-card h-100">
            <h5 class="fw-bold mb-3">Lưu trú hiện tại của tôi</h5>
            <?php if ($residence === null): ?>
                <p class="text-muted small mb-0">Bạn chưa có thông tin lưu trú đang hoạt động.</p>
            <?php else: ?>
                <div class="row g-2 small bg-light p-3 rounded-3 border mb-3">
                    <div class="col-md-6"><strong>Phòng:</strong> <?= e($residence['room_name']) ?> (<?= e($residence['building_name']) ?>, <?= e($residence['area_name']) ?>)</div>
                    <div class="col-md-6"><strong>Giường:</strong> #<?= (int) $residence['bed_id'] ?> (<?= e(Labels::get('bed_type', $residence['bed_type'])) ?>)</div>
                    <div class="col-md-6"><strong>Thời hạn:</strong> <?= e(format_date($residence['start_date'])) ?> → <?= e(format_date($residence['end_date'])) ?></div>
                    <div class="col-md-6"><strong>Điện nước:</strong>
                        <span class="mingu-badge <?= $residence['is_utilities_cut'] ? 'badge-soft-danger' : 'badge-soft-success' ?>">
                            <?= $residence['is_utilities_cut'] ? 'Đang bị ngắt' : 'Bình thường' ?>
                        </span>
                    </div>
                </div>
                <form action="/sinh-vien/ky-tuc-xa/thay-doi" method="post" class="row g-2 align-items-end">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="residence_id" value="<?= (int) $residence['id'] ?>">
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold">Loại yêu cầu</label>
                        <select name="change_type" class="form-select form-select-sm rounded-3">
                            <option value="EXTEND">Gia hạn</option>
                            <option value="TRANSFER">Chuyển phòng</option>
                            <option value="TERMINATE">Chấm dứt</option>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold">Ngày kết thúc mới (nếu gia hạn)</label>
                        <input type="date" name="new_end_date" class="form-control form-control-sm rounded-3">
                    </div>
                    <div class="col-sm-4">
                        <button type="submit" class="btn mingu-btn-dark mingu-btn-pill btn-sm w-100">Gửi yêu cầu</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<h2 class="h5 fw-bold mb-2">Đăng ký lưu trú của tôi</h2>
<div class="mingu-table-wrap mb-4">
    <table class="table mingu-table">
        <thead><tr><th>Mã</th><th>Kỳ / Loại phòng</th><th>Tiền phòng (5T)</th><th>Trạng thái</th><th>Ghi chú</th><th class="text-end">Thao tác</th></tr></thead>
        <tbody>
            <?php if (empty($registrations)): ?>
                <tr><td colspan="6" class="text-center text-muted py-3">Chưa có đăng ký nào.</td></tr>
            <?php else: ?>
                <?php foreach ($registrations as $rr): ?>
                    <tr>
                        <td class="fw-semibold">#<?= (int) $rr['id'] ?></td>
                        <td class="small">
                            <strong><?= e($rr['term']) ?></strong><br>
                            <?= (int) $rr['capacity'] ?> người • <?= $rr['has_air_conditioning'] ? 'Có ĐH' : 'Không ĐH' ?> • <?= e(Labels::get('dorm_standard', $rr['standard'])) ?>
                        </td>
                        <td class="small fw-semibold">
                            <?= e(format_vnd((float) $rr['monthly_price'] * (int) $rr['month_count'])) ?>
                            <?php if (!empty($rr['invoice_status'])): ?>
                                <div><span class="mingu-badge <?= e(Labels::badgeClass($rr['invoice_status'])) ?>"><?= e(Labels::get('invoice_status', $rr['invoice_status'])) ?></span></div>
                            <?php endif; ?>
                        </td>
                        <td><span class="mingu-badge <?= e(Labels::badgeClass($rr['status'])) ?>"><?= e(Labels::get('residence_registration_status', $rr['status'])) ?></span></td>
                        <td class="small text-muted"><?= e($rr['review_note'] ?: '—') ?></td>
                        <td class="text-end">
                            <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                <?php if ($rr['status'] === 'NEED_SUPPLEMENT'): ?>
                                    <form action="/sinh-vien/ky-tuc-xa/dang-ky/<?= (int) $rr['id'] ?>/bo-sung" method="post" enctype="multipart/form-data" class="d-inline-flex gap-1">
                                        <?= Csrf::field() ?>
                                        <input type="file" name="supplement_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="form-control form-control-sm" style="width:150px;" required>
                                        <button type="submit" class="btn btn-sm mingu-btn-dark rounded-pill px-2">Tải lên</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($rr['status'] === 'AWAITING_PAYMENT' && !empty($rr['invoice_id'])): ?>
                                    <form action="/sinh-vien/hoa-don/<?= (int) $rr['invoice_id'] ?>/thanh-toan" method="post" class="d-inline">
                                        <?= Csrf::field() ?><input type="hidden" name="return_to" value="/sinh-vien/ky-tuc-xa">
                                        <button type="submit" class="btn btn-sm mingu-btn-navy mingu-btn-pill px-3" data-confirm="Thanh toán tiền phòng <?= e(format_vnd($rr['invoice_amount'])) ?> từ ví?">Thanh toán</button>
                                    </form>
                                <?php endif; ?>
                                <?php if (!in_array($rr['status'], ['CANCELLED', 'REJECTED'], true)): ?>
                                    <form action="/sinh-vien/ky-tuc-xa/dang-ky/<?= (int) $rr['id'] ?>/huy" method="post" class="d-inline">
                                        <?= Csrf::field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2" data-confirm="Hủy đăng ký lưu trú này? Nếu đã thanh toán sẽ hoàn đủ tiền vào ví.">Hủy</button>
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

<h2 class="h5 fw-bold mb-2">Yêu cầu gia hạn / chuyển phòng / chấm dứt</h2>
<div class="mingu-table-wrap mb-4">
    <table class="table mingu-table">
        <thead><tr><th>Mã</th><th>Loại</th><th>Ngày kết thúc mới</th><th>Trạng thái</th><th class="text-end">Hóa đơn</th></tr></thead>
        <tbody>
            <?php if (empty($changeRequests)): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">Chưa có yêu cầu thay đổi nào.</td></tr>
            <?php else: ?>
                <?php foreach ($changeRequests as $rc): ?>
                    <tr>
                        <td>#<?= (int) $rc['id'] ?></td>
                        <td><?= e(Labels::get('residence_change_type', $rc['change_type'])) ?></td>
                        <td class="small text-muted"><?= e(format_date($rc['new_end_date'])) ?></td>
                        <td><span class="mingu-badge <?= e(Labels::badgeClass($rc['status'])) ?>"><?= e(Labels::get('residence_change_status', $rc['status'])) ?></span></td>
                        <td class="text-end">
                            <?php if ($rc['status'] === 'AWAITING_PAYMENT' && !empty($rc['invoice_id'])): ?>
                                <form action="/sinh-vien/hoa-don/<?= (int) $rc['invoice_id'] ?>/thanh-toan" method="post" class="d-inline">
                                    <?= Csrf::field() ?><input type="hidden" name="return_to" value="/sinh-vien/ky-tuc-xa">
                                    <button type="submit" class="btn btn-sm mingu-btn-navy mingu-btn-pill px-3">Thanh toán <?= e(format_vnd($rc['invoice_amount'])) ?></button>
                                </form>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<h2 class="h5 fw-bold mb-2">Bảng giá phòng ký túc xá (đồng/người/tháng)</h2>
<div class="mingu-table-wrap">
    <table class="table mingu-table">
        <thead><tr><th>Sức chứa</th><th>Điều hòa</th><th>Tiêu chuẩn</th><th class="text-end">Đơn giá/tháng</th><th class="text-end">Trọn kỳ (5 tháng)</th></tr></thead>
        <tbody>
            <?php foreach ($prices as $p): ?>
                <tr>
                    <td><?= (int) $p['capacity'] ?> người</td>
                    <td><?= $p['has_air_conditioning'] ? 'Có' : 'Không' ?></td>
                    <td><?= e(Labels::get('dorm_standard', $p['standard'])) ?></td>
                    <td class="text-end fw-semibold"><?= e(format_vnd($p['monthly_price'])) ?></td>
                    <td class="text-end text-primary fw-semibold"><?= e(format_vnd((float) $p['monthly_price'] * 5)) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
