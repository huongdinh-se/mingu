<?php
declare(strict_types=1);

if (empty($flash)) {
    return;
}
?>
<div class="mingu-alerts mb-3">
    <?php foreach ($flash as $item): ?>
        <?php
        $type = in_array($item['type'], ['success', 'danger', 'warning', 'info'], true) ? $item['type'] : 'info';
        if ($type === 'success') {
            $icon = 'bi-check-circle-fill';
        } elseif ($type === 'danger') {
            $icon = 'bi-exclamation-triangle-fill';
        } elseif ($type === 'warning') {
            $icon = 'bi-exclamation-circle-fill';
        } else {
            $icon = 'bi-info-circle-fill';
        }
        ?>
        <div class="alert alert-dismissible fade show d-flex align-items-center gap-2 mingu-rounded mingu-alert-box" role="alert">
            <i class="bi <?= e($icon) ?>"></i>
            <span><?= e($item['message']) ?></span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    <?php endforeach; ?>
</div>
