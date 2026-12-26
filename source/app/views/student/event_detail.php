<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;

$isRegistered = $registration !== null && $registration['status'] === 'REGISTERED';
?>
<div class="mb-3">
    <div class="small text-muted mb-1"><a href="/sinh-vien/su-kien" class="text-decoration-none text-muted">Sự kiện</a> / Chi tiết</div>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <div class="d-flex gap-2 mb-2">
                <span class="mingu-badge badge-soft-neutral"><?= e(Labels::get('event_type', $event['event_type'])) ?></span>
                <span class="mingu-badge <?= e(Labels::badgeClass($event['status'])) ?>"><?= e(Labels::get('event_status', $event['status'])) ?></span>
                <span class="mingu-badge badge-soft-info"><?= e(Labels::get('event_format', $event['format'])) ?></span>
            </div>
            <h1 class="h3 fw-bold mb-1"><?= e($event['name']) ?></h1>
        </div>
        <div class="h5 fw-bold mingu-text-strong mb-0">+<?= (int) $event['training_points'] ?> điểm RL</div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7 d-flex flex-column gap-4">
        <div class="mingu-card">
            <?php if (!empty($event['image_url'])): ?>
                <img src="<?= e($event['image_url']) ?>" alt="<?= e($event['name']) ?>" class="img-fluid mingu-rounded mb-3 w-100 mingu-event-cover">
            <?php endif; ?>
            <p class="mb-3"><?= nl2br(e($event['description'])) ?></p>
            <div class="row g-2 small text-secondary bg-light p-3 mingu-rounded">
                <div class="col-md-6"><strong>Thời gian:</strong> <?= e(format_datetime($event['event_time'])) ?></div>
                <div class="col-md-6"><strong>Hạn đăng ký:</strong> <?= e(format_datetime($event['registration_deadline'])) ?></div>
                <div class="col-md-6"><strong>Địa điểm:</strong> <?= e($event['location'] ?: 'Trực tuyến') ?></div>
                <div class="col-md-6"><strong>Số lượng:</strong> <?= (int) $event['registered_count'] ?> / <?= (int) $event['max_participants'] ?></div>
                <?php if (!empty($event['join_link'])): ?>
                    <div class="col-12"><strong>Liên kết tham gia:</strong> <a href="<?= e($event['join_link']) ?>" target="_blank" rel="noopener"><?= e($event['join_link']) ?></a></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Đánh giá sự kiện (<?= count($reviews) ?>)</h5>
            <?php if ($event['status'] === 'ENDED'): ?>
                <form action="/sinh-vien/su-kien/<?= (int) $event['id'] ?>/danh-gia" method="post" class="mb-4 pb-3">
                    <?= Csrf::field() ?>
                    <div class="row g-2 mb-2">
                        <div class="col-sm-4">
                            <select name="rating" class="form-select form-select-sm mingu-rounded" required>
                                <option value="5">5 sao - Rất hay</option>
                                <option value="4">4 sao - Tốt</option>
                                <option value="3">3 sao - Bình thường</option>
                                <option value="2">2 sao - Chưa tốt</option>
                                <option value="1">1 sao - Kém</option>
                            </select>
                        </div>
                        <div class="col-sm-8">
                            <input type="text" name="content" class="form-control form-control-sm mingu-rounded" placeholder="Chia sẻ cảm nhận về sự kiện..." required>
                        </div>
                    </div>
                    <button type="submit" class="btn mingu-btn-dark mingu-btn-pill btn-sm px-4">Gửi đánh giá</button>
                </form>
            <?php else: ?>
                <p class="small text-muted">Đánh giá sẽ mở sau khi sự kiện kết thúc.</p>
            <?php endif; ?>

            <?php if (empty($reviews)): ?>
                <p class="small text-muted mb-0">Chưa có đánh giá nào.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($reviews as $rv): ?>
                        <div class="pb-2">
                            <div class="d-flex justify-content-between">
                                <strong class="small"><?= e($rv['student_name']) ?></strong>
                                <span class="mingu-text-muted small"><?= str_repeat('★', (int) $rv['rating']) ?><?= str_repeat('☆', 5 - (int) $rv['rating']) ?></span>
                            </div>
                            <div class="small text-secondary"><?= e($rv['content']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5 d-flex flex-column gap-4">
        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Đăng ký tham gia</h5>
            <?php if ($isRegistered): ?>
                <div class="alert mingu-alert-box mingu-rounded py-2 small mb-3">
                    <i class="bi bi-check-circle-fill me-1"></i>Bạn đã đăng ký sự kiện này.
                </div>
                <?php if ($event['status'] === 'UPCOMING' && strtotime((string) $event['registration_deadline']) >= time()): ?>
                    <form action="/sinh-vien/su-kien/<?= (int) $event['id'] ?>/huy-dang-ky" method="post">
                        <?= Csrf::field() ?>
                        <button type="submit" class="btn mingu-btn-outline mingu-btn-pill btn-sm w-100"
                                data-confirm="Bạn chắc chắn muốn hủy đăng ký sự kiện này?">Hủy đăng ký</button>
                    </form>
                <?php endif; ?>
            <?php elseif ($event['status'] === 'UPCOMING'): ?>
                <form action="/sinh-vien/su-kien/<?= (int) $event['id'] ?>/dang-ky" method="post">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn mingu-btn-navy mingu-btn-pill w-100">Đăng ký tham gia ngay</button>
                </form>
            <?php else: ?>
                <p class="small text-muted mb-0">Sự kiện hiện không mở đăng ký mới.</p>
            <?php endif; ?>
        </div>

        <div class="mingu-card">
            <h5 class="fw-bold mb-2">Điểm danh bằng ảnh chụp</h5>
            <?php if ($registration !== null && !empty($registration['checkin_image_url'])): ?>
                <img src="<?= e($registration['checkin_image_url']) ?>" alt="Ảnh điểm danh" class="img-fluid mingu-rounded mb-2">
                <div class="d-flex gap-2 flex-wrap mb-2">
                    <span class="mingu-badge <?= e(Labels::badgeClass($registration['attendance_result'])) ?>">
                        Điểm danh: <?= e(Labels::get('attendance_result', $registration['attendance_result'])) ?>
                    </span>
                    <span class="mingu-badge <?= e(Labels::badgeClass($registration['training_point_status'])) ?>">
                        Điểm RL: <?= e(Labels::get('training_point_status', $registration['training_point_status'])) ?>
                    </span>
                </div>
            <?php endif; ?>

            <?php if ($isRegistered && $event['status'] === 'ONGOING'): ?>
                <form action="/sinh-vien/su-kien/<?= (int) $event['id'] ?>/diem-danh" method="post" enctype="multipart/form-data">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="checkin_data_url" id="checkinDataUrl">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <button type="button" id="startCameraBtn" class="btn btn-sm mingu-btn-outline mingu-btn-pill"><i class="bi bi-camera me-1"></i>Mở camera</button>
                        <button type="button" id="switchCameraBtn" class="btn btn-sm mingu-btn-outline mingu-btn-pill d-none"><i class="bi bi-arrow-repeat me-1"></i>Đổi cam</button>
                        <button type="button" id="snapPhotoBtn" class="btn btn-sm mingu-btn-dark mingu-btn-pill d-none"><i class="bi bi-circle-fill me-1"></i>Chụp ảnh</button>
                    </div>
                    <div class="small text-muted mb-2" id="cameraStatus">Chụp ảnh trực tiếp hoặc chọn tệp ảnh từ thiết bị.</div>
                    <video id="checkinVideo" autoplay playsinline class="w-100 mingu-rounded mb-2 d-none"></video>
                    <canvas id="checkinCanvas" class="d-none"></canvas>
                    <img id="checkinPreview" alt="Xem trước ảnh điểm danh" class="img-fluid mingu-rounded mb-2 d-none">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Hoặc tải ảnh chụp trực tiếp</label>
                        <input type="file" name="checkin_image" accept="image/*" capture="environment" class="form-control form-control-sm mingu-rounded">
                    </div>
                    <button type="submit" class="btn mingu-btn-navy mingu-btn-pill btn-sm w-100">Gửi điểm danh</button>
                </form>
                <script src="/assets/js/camera.js"></script>
            <?php else: ?>
                <p class="small text-muted mb-0">Điểm danh chỉ mở khi bạn đã đăng ký và sự kiện ở trạng thái <strong>Đang diễn ra</strong>.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
