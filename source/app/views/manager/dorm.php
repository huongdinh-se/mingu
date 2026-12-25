<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
/** @var array<int, array<string, mixed>> $areas */
/** @var array<int, array<string, mixed>> $buildings */
/** @var array<int, array<string, mixed>> $floors */
/** @var array<int, array<string, mixed>> $rooms */
/** @var array<int, array<int, array<string, mixed>>> $roomResidents */
/** @var array<int, array<string, mixed>> $prices */
/** @var array<int, array<string, mixed>> $vacantBeds */
/** @var array<int, array<string, mixed>> $registrations */
/** @var array<int, array<string, mixed>> $changeRequests */
/** @var array<int, array<string, mixed>> $utilityInvoices */
?>
<div class="mb-4">
    <div class="small text-muted mb-1">Khu vực quản lý / Ký túc xá</div>
    <h1 class="h3 fw-bold mb-1">Quản lý ký túc xá</h1>
    <p class="text-secondary mb-0">Duyệt đăng ký, xếp giường theo giới tính, xử lý thay đổi lưu trú, chọn trưởng phòng &amp; lập hóa đơn điện nước.</p>
</div>

<!-- 1. Registrations & Bed assignment -->
<h2 class="h5 fw-bold mb-2">Đăng ký lưu trú</h2>
<div class="mingu-table-wrap mb-4">
    <table class="table mingu-table">
        <thead><tr><th>Sinh viên</th><th>Kỳ / Phòng</th><th>Trạng thái</th><th class="text-end">Xử lý</th></tr></thead>
        <tbody>
            <?php if (empty($registrations)): ?>
                <tr><td colspan="4" class="text-center text-muted py-3">Chưa có đăng ký lưu trú nào.</td></tr>
            <?php else: ?>
                <?php foreach ($registrations as $rr): ?>
                    <tr>
                        <td class="small"><strong><?= e($rr['student_name']) ?></strong> (<?= e($rr['student_gender'] ?: '—') ?>)<div class="text-muted"><?= e($rr['student_email']) ?></div></td>
                        <td class="small">
                            <strong><?= e($rr['term']) ?></strong> — <?= (int) $rr['capacity'] ?> người, <?= $rr['has_air_conditioning'] ? 'Có ĐH' : 'Không ĐH' ?>, <?= e(Labels::get('dorm_standard', $rr['standard'])) ?>
                            <div class="text-muted">5 tháng: <?= e(format_vnd((float) $rr['monthly_price'] * (int) $rr['month_count'])) ?></div>
                            <?php if (!empty($rr['supplement_file_url'])): ?><a href="<?= e($rr['supplement_file_url']) ?>" target="_blank" rel="noopener">Giấy tờ bổ sung</a><?php endif; ?>
                        </td>
                        <td><span class="mingu-badge <?= e(Labels::badgeClass($rr['status'])) ?>"><?= e(Labels::get('residence_registration_status', $rr['status'])) ?></span></td>
                        <td class="text-end">
                            <?php if (in_array($rr['status'], ['PENDING', 'NEED_SUPPLEMENT'], true)): ?>
                                <div class="d-flex flex-column gap-1 align-items-end">
                                    <form action="/quan-ly/ky-tuc-xa/dang-ky/<?= (int) $rr['id'] ?>/duyet" method="post" class="d-inline-flex gap-1">
                                        <?= Csrf::field() ?><input type="hidden" name="action" value="approve">
                                        <input type="date" name="payment_due_date" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" class="form-control form-control-sm" style="width:135px;">
                                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-2">Duyệt</button>
                                    </form>
                                    <form action="/quan-ly/ky-tuc-xa/dang-ky/<?= (int) $rr['id'] ?>/duyet" method="post" class="d-inline-flex gap-1">
                                        <?= Csrf::field() ?><input type="hidden" name="action" value="supplement">
                                        <input type="text" name="review_note" class="form-control form-control-sm" style="width:135px;" placeholder="Yêu cầu bổ sung">
                                        <button type="submit" class="btn btn-sm btn-outline-warning rounded-pill px-2">Bổ sung</button>
                                    </form>
                                    <form action="/quan-ly/ky-tuc-xa/dang-ky/<?= (int) $rr['id'] ?>/duyet" method="post" class="d-inline-flex gap-1">
                                        <?= Csrf::field() ?><input type="hidden" name="action" value="reject">
                                        <input type="text" name="review_note" class="form-control form-control-sm" style="width:135px;" placeholder="Lý do từ chối">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2">Từ chối</button>
                                    </form>
                                </div>
                            <?php elseif ($rr['status'] === 'APPROVED' && empty($rr['residence_id'])): ?>
                                <form action="/quan-ly/ky-tuc-xa/dang-ky/<?= (int) $rr['id'] ?>/xep-giuong" method="post" class="d-inline-flex gap-1">
                                    <?= Csrf::field() ?>
                                    <select name="bed_id" class="form-select form-select-sm" style="width:190px;" required>
                                        <option value="">-- Chọn giường trống --</option>
                                        <?php foreach ($vacantBeds as $vb): ?>
                                            <option value="<?= (int) $vb['id'] ?>"><?= e($vb['room_name']) ?> #<?= (int) $vb['id'] ?> (<?= e(Labels::get('dorm_gender', $vb['gender'])) ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm mingu-btn-navy rounded-pill px-3">Xếp giường</button>
                                </form>
                            <?php else: ?>
                                <span class="small text-muted"><?= !empty($rr['bed_id']) ? 'Giường #' . (int) $rr['bed_id'] : '—' ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- 2. Residence change requests -->
<h2 class="h5 fw-bold mb-2">Yêu cầu thay đổi lưu trú</h2>
<div class="mingu-table-wrap mb-4">
    <table class="table mingu-table">
        <thead><tr><th>SV / Phòng hiện tại</th><th>Loại</th><th>Trạng thái</th><th class="text-end">Xử lý</th></tr></thead>
        <tbody>
            <?php if (empty($changeRequests)): ?>
                <tr><td colspan="4" class="text-center text-muted py-3">Chưa có yêu cầu thay đổi nào.</td></tr>
            <?php else: ?>
                <?php foreach ($changeRequests as $rc): ?>
                    <tr>
                        <td class="small"><strong><?= e($rc['student_name']) ?></strong> — Phòng <?= e($rc['current_room_name']) ?></td>
                        <td class="small"><?= e(Labels::get('residence_change_type', $rc['change_type'])) ?></td>
                        <td><span class="mingu-badge <?= e(Labels::badgeClass($rc['status'])) ?>"><?= e(Labels::get('residence_change_status', $rc['status'])) ?></span></td>
                        <td class="text-end">
                            <?php if ($rc['status'] === 'PENDING'): ?>
                                <form action="/quan-ly/ky-tuc-xa/thay-doi/<?= (int) $rc['id'] ?>/xu-ly" method="post" class="d-inline-flex gap-1">
                                    <?= Csrf::field() ?><input type="hidden" name="decision" value="approve">
                                    <?php if ($rc['change_type'] === 'TRANSFER'): ?>
                                        <select name="target_bed_id" class="form-select form-select-sm" style="width:160px;" required>
                                            <option value="">-- Giường mới --</option>
                                            <?php foreach ($vacantBeds as $vb): ?>
                                                <option value="<?= (int) $vb['id'] ?>"><?= e($vb['room_name']) ?> #<?= (int) $vb['id'] ?> (<?= e(Labels::get('dorm_gender', $vb['gender'])) ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php endif; ?>
                                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-2">Duyệt</button>
                                </form>
                                <form action="/quan-ly/ky-tuc-xa/thay-doi/<?= (int) $rc['id'] ?>/xu-ly" method="post" class="d-inline">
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

<!-- 3. Rooms, Room Head & Utility Invoices -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <h2 class="h5 fw-bold mb-2">Danh sách phòng &amp; Trưởng phòng</h2>
        <div class="mingu-table-wrap">
            <table class="table mingu-table">
                <thead><tr><th>Phòng</th><th>Loại</th><th>Giường</th><th>Điện nước</th><th>Trưởng phòng</th></tr></thead>
                <tbody>
                    <?php foreach ($rooms as $r): ?>
                        <tr>
                            <td class="small"><strong><?= e($r['name']) ?></strong><div class="text-muted"><?= e($r['area_name']) ?> • <?= e($r['building_name']) ?> • T<?= (int) $r['floor_number'] ?></div></td>
                            <td class="small"><?= (int) $r['capacity'] ?>N • <?= e(Labels::get('dorm_gender', $r['gender'])) ?> • <?= $r['has_air_conditioning'] ? 'ĐH' : 'KĐH' ?></td>
                            <td class="small"><?= (int) $r['vacant_beds'] ?>/<?= (int) $r['total_beds'] ?> trống</td>
                            <td><span class="mingu-badge <?= $r['is_utilities_cut'] ? 'badge-soft-danger' : 'badge-soft-success' ?>"><?= $r['is_utilities_cut'] ? 'Ngắt' : 'Bình thường' ?></span></td>
                            <td>
                                <form action="/quan-ly/ky-tuc-xa/phong/<?= (int) $r['id'] ?>/truong-phong" method="post" class="d-flex gap-1">
                                    <?= Csrf::field() ?>
                                    <select name="room_head_id" class="form-select form-select-sm" style="min-width:140px;">
                                        <option value="0">-- Chưa chọn --</option>
                                        <?php foreach ($roomResidents[(int) $r['id']] ?? [] as $res): ?>
                                            <option value="<?= (int) $res['id'] ?>" <?= ((int) $r['room_head_id'] === (int) $res['id']) ? 'selected' : '' ?>><?= e($res['full_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm mingu-btn-outline rounded-pill px-2">Lưu</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Lập hóa đơn điện nước</h5>
            <form action="/quan-ly/ky-tuc-xa/dien-nuoc" method="post">
                <?= Csrf::field() ?>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Phòng</label>
                    <select name="dorm_room_id" class="form-select form-select-sm rounded-3" required>
                        <?php foreach ($rooms as $r): ?>
                            <option value="<?= (int) $r['id'] ?>"><?= e($r['name']) ?> <?= $r['room_head_name'] ? '(TP: ' . e($r['room_head_name']) . ')' : '(Chưa có TP)' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Số tiền (đ)</label><input type="number" name="amount" min="1000" step="1000" class="form-control form-control-sm rounded-3" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Hạn thanh toán</label><input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" class="form-control form-control-sm rounded-3" required></div>
                <button type="submit" class="btn mingu-btn-navy mingu-btn-pill btn-sm w-100">Gửi hóa đơn cho trưởng phòng</button>
            </form>
        </div>
    </div>
</div>

<!-- 4. Structure CRUD (Compact) -->
<div class="row g-3">
    <div class="col-md-4">
        <div class="mingu-card">
            <h6 class="fw-bold mb-2">Thêm Khu / Tòa</h6>
            <form action="/quan-ly/ky-tuc-xa/khu" method="post" class="d-flex gap-1 mb-2"><?= Csrf::field() ?><input type="text" name="name" class="form-control form-control-sm" placeholder="Tên khu" required><button class="btn btn-sm mingu-btn-dark">Thêm</button></form>
            <form action="/quan-ly/ky-tuc-xa/toa" method="post" class="d-flex gap-1"><?= Csrf::field() ?><select name="dorm_area_id" class="form-select form-select-sm"><?php foreach ($areas as $a): ?><option value="<?= (int) $a['id'] ?>"><?= e($a['name']) ?></option><?php endforeach; ?></select><input type="text" name="name" class="form-control form-control-sm" placeholder="Tòa" required><button class="btn btn-sm mingu-btn-dark">Thêm</button></form>
        </div>
    </div>
    <div class="col-md-4">
        <div class="mingu-card">
            <h6 class="fw-bold mb-2">Thêm Tầng / Giường</h6>
            <form action="/quan-ly/ky-tuc-xa/tang" method="post" class="d-flex gap-1 mb-2"><?= Csrf::field() ?><select name="dorm_building_id" class="form-select form-select-sm"><?php foreach ($buildings as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?></select><input type="number" name="floor_number" class="form-control form-control-sm" placeholder="Tầng" required><button class="btn btn-sm mingu-btn-dark">Thêm</button></form>
            <form action="/quan-ly/ky-tuc-xa/giuong" method="post" class="d-flex gap-1"><?= Csrf::field() ?><select name="dorm_room_id" class="form-select form-select-sm"><?php foreach ($rooms as $r): ?><option value="<?= (int) $r['id'] ?>"><?= e($r['name']) ?></option><?php endforeach; ?></select><select name="bed_type" class="form-select form-select-sm"><option value="LOWER">Dưới</option><option value="UPPER">Trên</option><option value="SINGLE">Đơn</option></select><button class="btn btn-sm mingu-btn-dark">Thêm</button></form>
        </div>
    </div>
    <div class="col-md-4">
        <div class="mingu-card">
            <h6 class="fw-bold mb-2">Thêm Phòng</h6>
            <form action="/quan-ly/ky-tuc-xa/phong" method="post" class="row g-1">
                <?= Csrf::field() ?>
                <div class="col-6"><select name="dorm_floor_id" class="form-select form-select-sm"><?php foreach ($floors as $fl): ?><option value="<?= (int) $fl['id'] ?>"><?= e($fl['building_name']) ?>-T<?= (int) $fl['floor_number'] ?></option><?php endforeach; ?></select></div>
                <div class="col-6"><input type="text" name="name" class="form-control form-control-sm" placeholder="Tên phòng" required></div>
                <div class="col-4"><select name="capacity" class="form-select form-select-sm"><option value="4">4N</option><option value="6">6N</option><option value="8">8N</option></select></div>
                <div class="col-4"><select name="gender" class="form-select form-select-sm"><option value="MALE">Nam</option><option value="FEMALE">Nữ</option></select></div>
                <div class="col-4"><select name="standard" class="form-select form-select-sm"><option value="STANDARD">Chuẩn</option><option value="REPAINTED">Sơn mới</option><option value="NEW_AREA">Khu mới</option></select></div>
                <div class="col-8 form-check small ms-2"><input class="form-check-input" type="checkbox" name="has_air_conditioning" value="1"> Điều hòa</div>
                <div class="col-3"><button class="btn btn-sm mingu-btn-dark w-100">Thêm</button></div>
            </form>
        </div>
    </div>
</div>
