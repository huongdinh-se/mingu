<?php
declare(strict_types=1);
use App\Core\Csrf;
/** @var array<int, array<string, mixed>> $classes */
/** @var array<string, string> $errors */
/** @var array<string, mixed> $old */
?>
<div class="mingu-center-card mx-auto my-4" style="max-width:560px;">
    <a href="/" class="mingu-card-close" aria-label="Quay lại trang chủ" title="Quay lại trang chủ">
        <i class="bi bi-x-lg"></i>
    </a>
    <div class="text-center mb-4">
        <img src="/library/images/mingu_icon.png" alt="Mingu" width="52" height="52" class="mb-2" style="object-fit:contain;">
        <h2 class="fw-bold mb-1">Đăng ký tài khoản sinh viên</h2>
        <p class="text-secondary small mb-0">Tạo tài khoản bằng email VKU và chọn lớp học của bạn</p>
    </div>

    <form action="/dang-ky" method="post" novalidate>
        <?= Csrf::field() ?>
        <div class="mb-3">
            <label for="full_name" class="form-label fw-semibold">Họ và tên <span class="text-danger">*</span></label>
            <input type="text" class="form-control rounded-3 <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                   id="full_name" name="full_name" value="<?= e($old['full_name'] ?? '') ?>" placeholder="Nguyễn Văn An" required>
            <?php if (isset($errors['full_name'])): ?>
                <div class="invalid-feedback"><?= e($errors['full_name']) ?></div>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <label for="vku_email" class="form-label fw-semibold">Email VKU <span class="text-danger">*</span></label>
            <input type="email" class="form-control rounded-3 <?= isset($errors['vku_email']) ? 'is-invalid' : '' ?>"
                   id="vku_email" name="vku_email" value="<?= e($old['vku_email'] ?? '') ?>" placeholder="sv004@vku.udn.vn" required>
            <?php if (isset($errors['vku_email'])): ?>
                <div class="invalid-feedback"><?= e($errors['vku_email']) ?></div>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <label for="class_room_id" class="form-label fw-semibold">Lớp học <span class="text-danger">*</span></label>
            <select class="form-select rounded-3 <?= isset($errors['class_room_id']) ? 'is-invalid' : '' ?>"
                    id="class_room_id" name="class_room_id" required>
                <option value="">-- Chọn lớp --</option>
                <?php foreach ($classes as $cls): ?>
                    <option value="<?= (int) $cls['id'] ?>" <?= ((int) ($old['class_room_id'] ?? 0) === (int) $cls['id']) ? 'selected' : '' ?>>
                        <?= e($cls['name']) ?> — <?= e($cls['faculty_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['class_room_id'])): ?>
                <div class="invalid-feedback"><?= e($errors['class_room_id']) ?></div>
            <?php endif; ?>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-6">
                <label for="password" class="form-label fw-semibold">Mật khẩu <span class="text-danger">*</span></label>
                <input type="password" class="form-control rounded-3 <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                       id="password" name="password" placeholder="Tối thiểu 8 ký tự" required>
                <?php if (isset($errors['password'])): ?>
                    <div class="invalid-feedback"><?= e($errors['password']) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-sm-6">
                <label for="password_confirm" class="form-label fw-semibold">Xác nhận mật khẩu <span class="text-danger">*</span></label>
                <input type="password" class="form-control rounded-3 <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>"
                       id="password_confirm" name="password_confirm" placeholder="Nhập lại mật khẩu" required>
                <?php if (isset($errors['password_confirm'])): ?>
                    <div class="invalid-feedback"><?= e($errors['password_confirm']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <button type="submit" class="btn mingu-btn-dark mingu-btn-pill btn-lg w-100">
            Đăng ký tài khoản
        </button>
    </form>

    <div class="text-center mt-4 small text-secondary">
        Đã có tài khoản? <a href="/dang-nhap" class="fw-semibold text-dark">Đăng nhập</a>
    </div>
</div>
