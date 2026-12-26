<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
/** @var array<string, mixed> $profile */
/** @var array<string, string> $errors */
$role = (string) ($profile['role'] ?? '');
$actionUrl = match ($role) {
    'STUDENT' => '/sinh-vien/ho-so',
    'MANAGER' => '/quan-ly/ho-so',
    'ADMIN'   => '/quan-tri/ho-so',
    default   => '/',
};
?>
<div class="mb-3">
    <h1 class="h4 fw-bold mb-1">Hồ sơ cá nhân</h1>
    <p class="text-secondary small mb-0">Xem và cập nhật thông tin tài khoản của bạn.</p>
</div>

<div class="row g-3 align-items-stretch">
    <div class="col-lg-6">
        <div class="mingu-bento-panel h-100 d-flex flex-column justify-content-center align-items-center text-center">
            <?php if (!empty($profile['avatar_url'])): ?>
                <img src="<?= e($profile['avatar_url']) ?>" alt="Ảnh đại diện"
                     class="rounded-circle mb-3" width="116" height="116" style="object-fit:cover;">
            <?php else: ?>
                <div class="rounded-circle mb-3 d-flex align-items-center justify-content-center"
                     style="width:116px;height:116px;background:#E4E4E7;font-size:2.6rem;color:#52525B;">
                    <i class="bi bi-person"></i>
                </div>
            <?php endif; ?>

            <h5 class="fw-bold mb-1"><?= e($profile['full_name'] ?? '') ?></h5>
            <div class="text-secondary small mb-3"><?= e($profile['vku_email'] ?? '') ?></div>

            <div class="d-flex justify-content-center gap-2 flex-wrap mb-3">
                <span class="mingu-badge badge-soft-info"><?= e(Labels::get('role', $role)) ?></span>
                <span class="mingu-badge <?= e(Labels::badgeClass($profile['status'] ?? null)) ?>">
                    <?= e(Labels::get('account_status', $profile['status'] ?? null)) ?>
                </span>
            </div>

            <?php if ($role === 'STUDENT'): ?>
                <div class="w-100 text-start small d-flex flex-column gap-2 mt-2" style="max-width:320px;">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Lớp</span><span class="fw-semibold"><?= e($profile['class_name'] ?? '—') ?></span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Khoa</span><span class="fw-semibold text-end"><?= e($profile['faculty_name'] ?? '—') ?></span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">GV hướng dẫn</span><span class="fw-semibold text-end"><?= e($profile['advisor_name'] ?? '—') ?></span></div>
                    <div class="d-flex justify-content-between align-items-center py-1">
                        <span class="text-muted">Tình trạng học</span>
                        <span class="mingu-badge <?= e(Labels::badgeClass($profile['study_status'] ?? null)) ?>">
                            <?= e(Labels::get('study_status', $profile['study_status'] ?? null)) ?>
                        </span>
                    </div>
                </div>
            <?php elseif ($role === 'MANAGER'): ?>
                <div class="w-100 small d-flex justify-content-between mt-2" style="max-width:320px;">
                    <span class="text-muted">Lĩnh vực phụ trách</span>
                    <span class="fw-semibold"><?= e(Labels::get('managed_field', $profile['managed_field'] ?? null)) ?></span>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="mingu-bento-panel h-100 d-flex flex-column justify-content-center">
            <h6 class="fw-bold mb-3">Cập nhật thông tin cá nhân</h6>
            <form action="<?= e($actionUrl) ?>" method="post" enctype="multipart/form-data" novalidate>
                <?= Csrf::field() ?>
                <div class="row g-2">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold mb-1">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control form-control-sm <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                               value="<?= e($profile['full_name'] ?? '') ?>" required>
                        <?php if (isset($errors['full_name'])): ?><div class="invalid-feedback"><?= e($errors['full_name']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold mb-1">Ảnh đại diện (JPG/PNG/WEBP)</label>
                        <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm <?= isset($errors['avatar']) ? 'is-invalid' : '' ?>">
                        <input type="url" name="avatar_url" class="form-control form-control-sm mt-1 <?= isset($errors['avatar']) ? 'is-invalid' : '' ?>" placeholder="Hoặc dán URL ảnh đại diện">
                        <?php if (isset($errors['avatar'])): ?><div class="invalid-feedback d-block"><?= e($errors['avatar']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold mb-1">Ngày sinh</label>
                        <input type="date" name="date_of_birth" class="form-control form-control-sm <?= isset($errors['date_of_birth']) ? 'is-invalid' : '' ?>"
                               value="<?= e($profile['date_of_birth'] ?? '') ?>">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold mb-1">Giới tính</label>
                        <select name="gender" class="form-select form-select-sm <?= isset($errors['gender']) ? 'is-invalid' : '' ?>">
                            <option value="">Chọn</option>
                            <option value="MALE" <?= ($profile['gender'] ?? '') === 'MALE' ? 'selected' : '' ?>>Nam</option>
                            <option value="FEMALE" <?= ($profile['gender'] ?? '') === 'FEMALE' ? 'selected' : '' ?>>Nữ</option>
                            <option value="OTHER" <?= ($profile['gender'] ?? '') === 'OTHER' ? 'selected' : '' ?>>Khác</option>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold mb-1">Số CCCD</label>
                        <input type="text" name="citizen_id" class="form-control form-control-sm <?= isset($errors['citizen_id']) ? 'is-invalid' : '' ?>"
                               value="<?= e($profile['citizen_id'] ?? '') ?>">
                        <?php if (isset($errors['citizen_id'])): ?><div class="invalid-feedback"><?= e($errors['citizen_id']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold mb-1">Số điện thoại</label>
                        <input type="text" name="phone_number" class="form-control form-control-sm" value="<?= e($profile['phone_number'] ?? '') ?>">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold mb-1">Email cá nhân</label>
                        <input type="email" name="personal_email" class="form-control form-control-sm <?= isset($errors['personal_email']) ? 'is-invalid' : '' ?>"
                               value="<?= e($profile['personal_email'] ?? '') ?>">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold mb-1">Địa chỉ thường trú</label>
                        <input type="text" name="permanent_address" class="form-control form-control-sm" value="<?= e($profile['permanent_address'] ?? '') ?>">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold mb-1">Địa chỉ hiện tại</label>
                        <input type="text" name="current_address" class="form-control form-control-sm" value="<?= e($profile['current_address'] ?? '') ?>">
                    </div>
                    <div class="col-sm-6 pt-2">
                        <label class="form-label small fw-semibold mb-1">Mật khẩu hiện tại (nếu đổi)</label>
                        <input type="password" name="current_password" class="form-control form-control-sm <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>" placeholder="Bỏ trống nếu không đổi">
                    </div>
                    <div class="col-sm-6 pt-2">
                        <label class="form-label small fw-semibold mb-1">Mật khẩu mới</label>
                        <input type="password" name="new_password" class="form-control form-control-sm <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>" placeholder="Tối thiểu 8 ký tự">
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-3">
                    <button type="submit" class="btn mingu-btn-navy mingu-btn-pill btn-sm px-4">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </div>
</div>
