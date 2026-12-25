<?php
declare(strict_types=1);
/** @var string $featureName */
/** @var string $stageLabel */
?>
<div class="mingu-center-card text-center mx-auto my-5">
    <img src="/library/images/mingu_icon.png" alt="Mingu" width="56" height="56" class="mb-3" style="object-fit:contain;">
    <h2 class="fw-bold mb-2"><?= e($featureName) ?></h2>
    <p class="text-secondary mb-4">
        Chức năng này nằm trong kế hoạch <strong><?= e($stageLabel) ?></strong> và chưa được triển khai ở Stage 1.
    </p>
    <a href="/" class="btn mingu-btn-dark mingu-btn-pill px-4">
        <i class="bi bi-arrow-left me-1"></i> Quay về trang chủ
    </a>
</div>
