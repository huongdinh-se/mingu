<?php
declare(strict_types=1);
use App\Core\Csrf;
/** @var string|null $error */
/** @var string $oldEmail */
?>
<div class="mingu-center-card mx-auto my-5">
    <a href="/" class="mingu-card-close" aria-label="Quay lại trang chủ" title="Quay lại trang chủ">
        <i class="bi bi-x-lg"></i>
    </a>
    <div class="text-center mb-4">
        <img src="/library/images/mingu_icon.png" alt="Mingu" width="56" height="56" class="mb-2" style="object-fit:contain;">
        <h2 class="fw-bold mb-1">Đăng nhập</h2>
        <p class="text-secondary small mb-0">Sử dụng email VKU của bạn để truy cập hệ thống Mingu</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2 rounded-3 py-2">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span><?= e($error) ?></span>
        </div>
    <?php endif; ?>

    <form action="/dang-nhap" method="post" novalidate>
        <?= Csrf::field() ?>
        <div class="mb-3">
            <label for="vku_email" class="form-label fw-semibold">Email VKU <span class="text-danger">*</span></label>
            <input type="email" class="form-control form-control-lg rounded-3" id="vku_email" name="vku_email"
                   value="<?= e($oldEmail ?? '') ?>" placeholder="sv001@vku.udn.vn" required autofocus>
        </div>
        <div class="mb-4">
            <label for="password" class="form-label fw-semibold">Mật khẩu <span class="text-danger">*</span></label>
            <input type="password" class="form-control form-control-lg rounded-3" id="password" name="password"
                   placeholder="Nhập mật khẩu" required>
        </div>
        <button type="submit" class="btn mingu-btn-dark mingu-btn-pill btn-lg w-100">
            Đăng nhập <i class="bi bi-arrow-right ms-1"></i>
        </button>
    </form>

    <div class="text-center mt-4 small text-secondary">
        Chưa có tài khoản sinh viên? <a href="/dang-ky" class="fw-semibold text-dark">Đăng ký ngay</a>
    </div>
</div>
