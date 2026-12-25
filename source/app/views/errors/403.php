<?php
declare(strict_types=1);
/** @var string $errorMessage */
?>
<div class="mingu-center-card text-center mx-auto my-5">
    <div class="display-4 fw-bold text-danger mb-2">403</div>
    <h2 class="fw-bold mb-2">Không có quyền truy cập</h2>
    <p class="text-secondary mb-4"><?= e($errorMessage ?: 'Bạn không có quyền truy cập chức năng này.') ?></p>
    <a href="/" class="btn mingu-btn-dark mingu-btn-pill px-4"><i class="bi bi-house me-1"></i> Về trang chủ</a>
</div>
