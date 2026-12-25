<?php
declare(strict_types=1);
use App\Core\Labels;
use App\Services\EventService;
/** @var array<int, array<string, mixed>> $events */
/** @var array<int, array<string, mixed>> $myRegistrations */
/** @var int $totalPoints */
/** @var array<string, string> $filters */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <div class="small text-muted mb-1">Sinh viên / Sự kiện</div>
        <h1 class="h3 fw-bold mb-1">Sự kiện &amp; Điểm rèn luyện</h1>
        <p class="text-secondary mb-0">Đăng ký tham gia, điểm danh bằng ảnh trực tiếp và theo dõi điểm rèn luyện.</p>
    </div>
    <div class="mingu-stat-card py-2 px-4 text-end">
        <div class="small text-muted fw-semibold">Điểm rèn luyện đã ghi nhận</div>
        <div class="h4 fw-bold text-primary mb-0">+<?= (int) $totalPoints ?> điểm</div>
    </div>
</div>

<form method="get" action="/sinh-vien/su-kien" class="row g-2 mb-4">
    <div class="col-md-5">
        <input type="text" name="q" class="form-control rounded-pill" placeholder="Tìm tên sự kiện..." value="<?= e($filters['q'] ?? '') ?>">
    </div>
    <div class="col-md-3">
        <select name="type" class="form-select rounded-pill">
            <option value="">Tất cả loại</option>
            <?php foreach (EventService::EVENT_TYPES as $t): ?>
                <option value="<?= e($t) ?>" <?= ($filters['type'] ?? '') === $t ? 'selected' : '' ?>><?= e(Labels::get('event_type', $t)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="status" class="form-select rounded-pill">
            <option value="">Trạng thái</option>
            <?php foreach (EventService::STATUSES as $st): ?>
                <option value="<?= e($st) ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= e(Labels::get('event_status', $st)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn mingu-btn-dark mingu-btn-pill w-100">Lọc</button>
    </div>
</form>

<div class="row g-3 mb-5">
    <?php if (empty($events)): ?>
        <div class="col-12"><div class="mingu-card text-center text-muted py-4">Không tìm thấy sự kiện nào phù hợp.</div></div>
    <?php else: ?>
        <?php foreach ($events as $ev): ?>
            <div class="col-md-6 col-xl-4">
                <div class="mingu-card h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="mingu-badge badge-soft-neutral"><?= e(Labels::get('event_type', $ev['event_type'])) ?></span>
                        <span class="mingu-badge <?= e(Labels::badgeClass($ev['status'])) ?>"><?= e(Labels::get('event_status', $ev['status'])) ?></span>
                    </div>
                    <h5 class="fw-bold mb-2"><?= e($ev['name']) ?></h5>
                    <div class="small text-secondary d-flex flex-column gap-1 mb-3">
                        <div><i class="bi bi-clock me-1"></i><?= e(format_datetime($ev['event_time'])) ?></div>
                        <div><i class="bi bi-geo-alt me-1"></i><?= e($ev['location'] ?: Labels::get('event_format', $ev['format'])) ?></div>
                        <div><i class="bi bi-people me-1"></i><?= (int) $ev['registered_count'] ?> / <?= (int) $ev['max_participants'] ?> đã đăng ký</div>
                        <div><i class="bi bi-award me-1"></i>+<?= (int) $ev['training_points'] ?> điểm rèn luyện</div>
                    </div>
                    <div class="mt-auto">
                        <a href="/sinh-vien/su-kien/<?= (int) $ev['id'] ?>" class="btn mingu-btn-outline mingu-btn-pill btn-sm w-100">Xem chi tiết</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<h2 class="h5 fw-bold mb-3">Sự kiện tôi đã đăng ký (<?= count($myRegistrations) ?>)</h2>
<div class="mingu-table-wrap">
    <table class="table mingu-table">
        <thead><tr><th>Sự kiện</th><th>Thời gian</th><th>Đăng ký</th><th>Điểm danh</th><th>Điểm RL</th></tr></thead>
        <tbody>
            <?php if (empty($myRegistrations)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Bạn chưa đăng ký sự kiện nào.</td></tr>
            <?php else: ?>
                <?php foreach ($myRegistrations as $mr): ?>
                    <tr>
                        <td><a href="/sinh-vien/su-kien/<?= (int) $mr['event_id'] ?>" class="fw-semibold text-dark text-decoration-none"><?= e($mr['event_name']) ?></a></td>
                        <td class="text-muted small"><?= e(format_datetime($mr['event_time'])) ?></td>
                        <td><span class="mingu-badge <?= e(Labels::badgeClass($mr['status'])) ?>"><?= e(Labels::get('event_reg_status', $mr['status'])) ?></span></td>
                        <td>
                            <?php if (!empty($mr['attendance_result'])): ?>
                                <span class="mingu-badge <?= e(Labels::badgeClass($mr['attendance_result'])) ?>"><?= e(Labels::get('attendance_result', $mr['attendance_result'])) ?></span>
                            <?php else: ?>
                                <span class="text-muted small">Chưa điểm danh</span>
                            <?php endif; ?>
                        </td>
                        <td class="small">
                            <?php if (($mr['training_point_status'] ?? '') === 'RECORDED'): ?>
                                <span class="fw-bold text-success">+<?= (int) $mr['training_points'] ?> điểm</span>
                            <?php elseif (!empty($mr['training_point_status'])): ?>
                                <span class="mingu-badge <?= e(Labels::badgeClass($mr['training_point_status'])) ?>"><?= e(Labels::get('training_point_status', $mr['training_point_status'])) ?></span>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
