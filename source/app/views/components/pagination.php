<?php
declare(strict_types=1);
/** @var int $page */
/** @var int $totalPages */
/** @var string $baseUrl */
$page = max(1, (int) ($page ?? 1));
$totalPages = max(1, (int) ($totalPages ?? 1));
if ($totalPages <= 1) {
    return;
}
$sep = str_contains($baseUrl ?? '', '?') ? '&' : '?';
?>
<nav aria-label="Phân trang" class="mt-3">
    <ul class="pagination pagination-sm justify-content-end mb-0">
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e($baseUrl . $sep . 'page=' . ($page - 1)) ?>">Trước</a>
        </li>
        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= e($baseUrl . $sep . 'page=' . $i) ?>"><?= $i ?></a>
            </li>
        <?php endfor; ?>
        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e($baseUrl . $sep . 'page=' . ($page + 1)) ?>">Sau</a>
        </li>
    </ul>
</nav>
