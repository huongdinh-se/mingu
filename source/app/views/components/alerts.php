<?php
declare(strict_types=1);
/** @var array<int, array{type: string, message: string}> $flash */
if (empty($flash)) {
    return;
}
?>
<div class="mingu-alerts mb-3">
    <?php foreach ($flash as $item): ?>
        <?php
        $type = in_array($item['type'], ['success', 'danger', 'warning', 'info'], true) ? $item['type'] : 'info';
        $icon = match ($type) {
            'success' => 'bi-check-circle-fill',
            'danger'  => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-circle-fill',
            default   => 'bi-info-circle-fill',
        };
        ?>
        <div class="alert alert-<?= e($type) ?> alert-dismissible fade show d-flex align-items-center gap-2 rounded-3" role="alert">
            <i class="bi <?= e($icon) ?>"></i>
            <span><?= e($item['message']) ?></span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    <?php endforeach; ?>
</div>
