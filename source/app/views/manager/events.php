<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
use App\Services\EventService;
/** @var array<int, array<string, mixed>> $events */
/** @var array<int, array<string, mixed>> $attendances */
?>
<div class="mb-4">
    <div class="small text-muted mb-1">Khu vực quản lý / Sự kiện</div>
    <h1 class="h3 fw-bold mb-1">Quản lý sự kiện &amp; Điểm danh</h1>
    <p class="text-secondary mb-0">Tạo sự kiện mới (tự động ở trạng thái Sắp diễn ra), hủy sự kiện và duyệt điểm danh cộng điểm rèn luyện.</p>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Tạo sự kiện mới</h5>
            <form action="/quan-ly/su-kien/luu" method="post" enctype="multipart/form-data">
                <?= Csrf::field() ?>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Tên sự kiện <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm rounded-3" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Loại sự kiện</label>
                        <select name="event_type" class="form-select form-select-sm rounded-3" required>
                            <?php foreach (EventService::EVENT_TYPES as $t): ?>
                                <option value="<?= e($t) ?>"><?= e(Labels::get('event_type', $t)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Hình thức</label>
                        <select name="format" class="form-select form-select-sm rounded-3" required>
                            <?php foreach (EventService::FORMATS as $f): ?>
                                <option value="<?= e($f) ?>"><?= e(Labels::get('event_format', $f)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Thời gian diễn ra</label>
                        <input type="datetime-local" name="event_time" class="form-control form-control-sm rounded-3" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Hạn đăng ký</label>
                        <input type="datetime-local" name="registration_deadline" class="form-control form-control-sm rounded-3" required>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Số lượng tối đa</label>
                        <input type="number" name="max_participants" min="1" value="80" class="form-control form-control-sm rounded-3" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Điểm rèn luyện</label>
                        <input type="number" name="training_points" min="0" value="3" class="form-control form-control-sm rounded-3" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Địa điểm (bắt buộc với Trực tiếp/Kết hợp)</label>
                    <input type="text" name="location" class="form-control form-control-sm rounded-3" placeholder="Hội trường A2">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Liên kết trực tuyến</label>
                    <input type="url" name="join_link" class="form-control form-control-sm rounded-3" placeholder="https://...">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Mô tả <span class="text-danger">*</span></label>
                    <textarea name="description" rows="3" class="form-control form-control-sm rounded-3" required></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Ảnh sự kiện</label>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm rounded-3">
                </div>
                <div class="mb-3">
                    <input type="url" name="image_url" class="form-control form-control-sm rounded-3" placeholder="Hoặc dán URL ảnh sự kiện">
                </div>
                <button type="submit" class="btn mingu-btn-navy mingu-btn-pill btn-sm w-100">Tạo sự kiện</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <h5 class="fw-bold mb-2">Danh sách sự kiện (<?= count($events) ?>)</h5>
        <div class="mingu-table-wrap">
            <table class="table mingu-table">
                <thead><tr><th>Sự kiện</th><th>Số lượng</th><th>Trạng thái</th><th class="text-end">Điều khiển</th></tr></thead>
                <tbody>
                    <?php foreach ($events as $ev): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($ev['name']) ?></div>
                                <div class="small text-muted"><?= e(format_datetime($ev['event_time'])) ?> • +<?= (int) $ev['training_points'] ?>đ</div>
                            </td>
                            <td class="small"><?= (int) $ev['registered_count'] ?>/<?= (int) $ev['max_participants'] ?></td>
                            <td><span class="mingu-badge <?= e(Labels::badgeClass($ev['status'])) ?>"><?= e(Labels::get('event_status', $ev['status'])) ?></span></td>
                            <td class="text-end">
                                <?php if ($ev['status'] !== 'CANCELLED'): ?>
                                    <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                                        <?php if ($ev['status'] === 'UPCOMING'): ?>
                                            <form action="/quan-ly/su-kien/<?= (int) $ev['id'] ?>/trang-thai" method="post" class="d-inline">
                                                <?= Csrf::field() ?><input type="hidden" name="status" value="ONGOING">
                                                <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-2">Bắt đầu</button>
                                            </form>
                                        <?php elseif ($ev['status'] === 'ONGOING'): ?>
                                            <form action="/quan-ly/su-kien/<?= (int) $ev['id'] ?>/trang-thai" method="post" class="d-inline">
                                                <?= Csrf::field() ?><input type="hidden" name="status" value="ENDED">
                                                <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-2">Kết thúc</button>
                                            </form>
                                        <?php endif; ?>
                                        <form action="/quan-ly/su-kien/<?= (int) $ev['id'] ?>/huy" method="post" class="d-inline">
                                            <?= Csrf::field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2"
                                                    data-confirm="Hủy sự kiện này? Hệ thống sẽ gửi thông báo cho tất cả sinh viên đã đăng ký.">Hủy</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<h2 class="h5 fw-bold mb-2">Duyệt điểm danh &amp; cộng điểm rèn luyện</h2>
<div class="mingu-table-wrap">
    <table class="table mingu-table">
        <thead><tr><th>Sinh viên</th><th>Sự kiện</th><th>Ảnh điểm danh</th><th>Kết quả</th><th class="text-end">Xử lý</th></tr></thead>
        <tbody>
            <?php if (empty($attendances)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Chưa có ảnh điểm danh nào cần duyệt.</td></tr>
            <?php else: ?>
                <?php foreach ($attendances as $att): ?>
                    <tr>
                        <td><div class="fw-semibold"><?= e($att['student_name']) ?></div><div class="small text-muted"><?= e($att['student_email']) ?></div></td>
                        <td class="small"><?= e($att['event_name']) ?> (+<?= (int) $att['training_points'] ?>đ)</td>
                        <td>
                            <?php if (!empty($att['checkin_image_url'])): ?>
                                <a href="<?= e($att['checkin_image_url']) ?>" target="_blank" rel="noopener" class="small">Xem ảnh</a>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="mingu-badge <?= e(Labels::badgeClass($att['attendance_result'])) ?>"><?= e(Labels::get('attendance_result', $att['attendance_result'])) ?></span>
                        </td>
                        <td class="text-end">
                            <?php if ($att['attendance_result'] === 'PENDING'): ?>
                                <div class="d-inline-flex gap-1">
                                    <form action="/quan-ly/su-kien/diem-danh/<?= (int) $att['id'] ?>/duyet" method="post" class="d-inline">
                                        <?= Csrf::field() ?><input type="hidden" name="result" value="PRESENT">
                                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">Có mặt</button>
                                    </form>
                                    <form action="/quan-ly/su-kien/diem-danh/<?= (int) $att['id'] ?>/duyet" method="post" class="d-inline">
                                        <?= Csrf::field() ?><input type="hidden" name="result" value="ABSENT">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Vắng</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="small text-muted"><?= e(Labels::get('training_point_status', $att['training_point_status'])) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
