<?php
declare(strict_types=1);
/** @var string $errorMessage */
?>
<div class="mingu-center-card text-center mx-auto my-5">
    <div class="display-4 fw-bold text-warning mb-2">500</div>
    <h2 class="fw-bold mb-2">Đã xảy ra lỗi hệ thống</h2>
    <p class="text-secondary mb-4"><?= e($errorMessage ?: 'Hệ thống gặp sự cố tạm thời. Vui lòng thử lại sau.') ?></p>
    <a href="/" class="btn mingu-btn-dark mingu-btn-pill px-4"><i class="bi bi-house me-1"></i> Về trang chủ</a>
</div>
