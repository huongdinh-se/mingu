<?php
declare(strict_types=1);
/** @var array<int, array<string, mixed>> $rows */
/** @var int $total */
/** @var int $page */
/** @var int $totalPages */
/** @var string $baseUrl */
?>
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Thông báo</h1>
    <p class="text-secondary mb-0">Tổng cộng <?= (int) $total ?> thông báo được gửi đến tài khoản của bạn.</p>
</div>

<div class="mingu-card p-0 overflow-hidden">
    <?php if (empty($rows)): ?>
        <div class="text-center text-muted py-5">
            <i class="bi bi-bell-slash fs-2 d-block mb-2"></i>
            Chưa có thông báo nào.
        </div>
    <?php else: ?>
        <ul class="list-group list-group-flush">
            <?php foreach ($rows as $n): ?>
                <li class="list-group-item d-flex justify-content-between align-items-start gap-3 py-3 px-4">
                    <div class="d-flex align-items-start gap-3">
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"
                              style="width:36px;height:36px;background:#EEF2F7;color:#1E3A5F;">
                            <i class="bi bi-bell"></i>
                        </span>
                        <span><?= e($n['content']) ?></span>
                    </div>
                    <span class="small text-muted text-nowrap"><?= e(format_datetime($n['created_at'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<?php require APP_ROOT . '/app/views/components/pagination.php'; ?>
