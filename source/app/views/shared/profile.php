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
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Hồ sơ cá nhân</h1>
    <p class="text-secondary mb-0">Xem và cập nhật thông tin tài khoản của bạn.</p>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="mingu-card text-center">
            <?php if (!empty($profile['avatar_url'])): ?>
                <img src="<?= e($profile['avatar_url']) ?>" alt="Ảnh đại diện"
                     class="rounded-circle mb-3 border" width="110" height="110" style="object-fit:cover;">
            <?php else: ?>
                <div class="rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center border"
                     style="width:110px;height:110px;background:#F3F4F6;font-size:2.5rem;color:#6B7280;">
                    <i class="bi bi-person"></i>
                </div>
            <?php endif; ?>
            <h5 class="fw-bold mb-1"><?= e($profile['full_name'] ?? '') ?></h5>
            <div class="text-secondary small mb-3"><?= e($profile['vku_email'] ?? '') ?></div>
            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <span class="mingu-badge badge-soft-info"><?= e(Labels::get('role', $role)) ?></span>
                <span class="mingu-badge <?= e(Labels::badgeClass($profile['status'] ?? null)) ?>">
                    <?= e(Labels::get('account_status', $profile['status'] ?? null)) ?>
                </span>
            </div>

            <?php if ($role === 'STUDENT'): ?>
                <hr class="my-3">
                <div class="text-start small d-flex flex-column gap-2">
                    <div class="d-flex justify-content-between"><span class="text-muted">Lớp:</span><span class="fw-semibold"><?= e($profile['class_name'] ?? '—') ?></span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Khoa:</span><span class="fw-semibold text-end"><?= e($profile['faculty_name'] ?? '—') ?></span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">GV hướng dẫn:</span><span class="fw-semibold text-end"><?= e($profile['advisor_name'] ?? '—') ?></span></div>
                    <div class="d-flex justify-content-between align-items-center"><span class="text-muted">Tình trạng học:</span>
                        <span class="mingu-badge <?= e(Labels::badgeClass($profile['study_status'] ?? null)) ?>">
                            <?= e(Labels::get('study_status', $profile['study_status'] ?? null)) ?>
                        </span>
                    </div>
                </div>
            <?php elseif ($role === 'MANAGER'): ?>
                <hr class="my-3">
                <div class="small text-start d-flex justify-content-between">
                    <span class="text-muted">Lĩnh vực phụ trách:</span>
                    <span class="fw-semibold"><?= e(Labels::get('managed_field', $profile['managed_field'] ?? null)) ?></span>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Cập nhật thông tin cá nhân</h5>
            <form action="<?= e($actionUrl) ?>" method="post" enctype="multipart/form-data" novalidate>
                <?= Csrf::field() ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control rounded-3 <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                               value="<?= e($profile['full_name'] ?? '') ?>" required>
                        <?php if (isset($errors['full_name'])): ?><div class="invalid-feedback"><?= e($errors['full_name']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Ảnh đại diện (JPG/PNG/WEBP)</label>
                        <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="form-control rounded-3 <?= isset($errors['avatar']) ? 'is-invalid' : '' ?>">
                        <?php if (isset($errors['avatar'])): ?><div class="invalid-feedback"><?= e($errors['avatar']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Ngày sinh</label>
                        <input type="date" name="date_of_birth" class="form-control rounded-3 <?= isset($errors['date_of_birth']) ? 'is-invalid' : '' ?>"
                               value="<?= e($profile['date_of_birth'] ?? '') ?>">
                        <?php if (isset($errors['date_of_birth'])): ?><div class="invalid-feedback"><?= e($errors['date_of_birth']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Giới tính</label>
                        <select name="gender" class="form-select rounded-3">
                            <option value="">-- Chọn --</option>
                            <option value="MALE" <?= ($profile['gender'] ?? '') === 'MALE' ? 'selected' : '' ?>>Nam</option>
                            <option value="FEMALE" <?= ($profile['gender'] ?? '') === 'FEMALE' ? 'selected' : '' ?>>Nữ</option>
                            <option value="OTHER" <?= ($profile['gender'] ?? '') === 'OTHER' ? 'selected' : '' ?>>Khác</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Số CCCD</label>
                        <input type="text" name="citizen_id" class="form-control rounded-3 <?= isset($errors['citizen_id']) ? 'is-invalid' : '' ?>"
                               value="<?= e($profile['citizen_id'] ?? '') ?>">
                        <?php if (isset($errors['citizen_id'])): ?><div class="invalid-feedback"><?= e($errors['citizen_id']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Số điện thoại</label>
                        <input type="text" name="phone_number" class="form-control rounded-3" value="<?= e($profile['phone_number'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Email cá nhân</label>
                        <input type="email" name="personal_email" class="form-control rounded-3 <?= isset($errors['personal_email']) ? 'is-invalid' : '' ?>"
                               value="<?= e($profile['personal_email'] ?? '') ?>">
                        <?php if (isset($errors['personal_email'])): ?><div class="invalid-feedback"><?= e($errors['personal_email']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Địa chỉ thường trú</label>
                        <input type="text" name="permanent_address" class="form-control rounded-3" value="<?= e($profile['permanent_address'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Địa chỉ hiện tại</label>
                        <input type="text" name="current_address" class="form-control rounded-3" value="<?= e($profile['current_address'] ?? '') ?>">
                    </div>
                </div>

                <hr class="my-4">
                <h6 class="fw-bold mb-3">Đổi mật khẩu (tùy chọn)</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Mật khẩu hiện tại</label>
                        <input type="password" name="current_password" class="form-control rounded-3 <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>">
                        <?php if (isset($errors['current_password'])): ?><div class="invalid-feedback"><?= e($errors['current_password']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Mật khẩu mới</label>
                        <input type="password" name="new_password" class="form-control rounded-3 <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>" placeholder="Tối thiểu 8 ký tự">
                        <?php if (isset($errors['new_password'])): ?><div class="invalid-feedback"><?= e($errors['new_password']) ?></div><?php endif; ?>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-end">
                    <button type="submit" class="btn mingu-btn-navy mingu-btn-pill px-4">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </div>
</div>
