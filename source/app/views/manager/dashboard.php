<?php
declare(strict_types=1);
use App\Core\Labels;
/** @var array<string, mixed> $currentUser */
/** @var string $managedField */
/** @var array<string, mixed> $summary */
$counts = $summary['counts'] ?? ['OPEN' => 0, 'CLAIMED' => 0, 'DONE' => 0];
?>
<div class="mb-4">
    <h1 class="h2 fw-bold mb-1">Xin chào, <?= e($currentUser['full_name'] ?? 'Quản lý') ?></h1>
    <p class="text-secondary mb-0">
        Phạm vi: Quản lý <?= e(Labels::get('managed_field', $managedField)) ?>
    </p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="mingu-stat-card">
            <div class="mingu-stat-label">Chờ nhận</div>
            <div class="mingu-stat-value"><?= (int) ($counts['OPEN'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="mingu-stat-card">
            <div class="mingu-stat-label">Đang xử lý</div>
            <div class="mingu-stat-value"><?= (int) ($counts['CLAIMED'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="mingu-stat-card">
            <div class="mingu-stat-label">Đã hoàn thành</div>
            <div class="mingu-stat-value"><?= (int) ($counts['DONE'] ?? 0) ?></div>
        </div>
    </div>
</div>

<h2 class="h5 fw-bold mb-3">Công việc thuộc lĩnh vực phụ trách</h2>
<div class="mingu-table-wrap">
    <table class="table mingu-table">
        <thead>
            <tr>
                <th>Mã việc</th>
                <th>Loại việc</th>
                <th>Đối tượng</th>
                <th>Trạng thái</th>
                <th>Thời điểm nhận</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($summary['tasks'])): ?>
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">Chưa có công việc nào trong lĩnh vực của bạn.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($summary['tasks'] as $t): ?>
                    <tr>
                        <td class="fw-semibold">#<?= (int) $t['id'] ?></td>
                        <td><?= e(Labels::get('task_type', $t['task_type'])) ?></td>
                        <td>#<?= (int) $t['reference_id'] ?></td>
                        <td>
                            <span class="mingu-badge <?= e(Labels::badgeClass($t['status'])) ?>">
                                <?= e(Labels::get('task_status', $t['status'])) ?>
                            </span>
                        </td>
                        <td class="text-muted"><?= e(format_datetime($t['claimed_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
