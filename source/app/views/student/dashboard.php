<?php
declare(strict_types=1);
use App\Core\Labels;
/** @var array<string, mixed> $currentUser */
/** @var array<string, mixed> $summary */
$walletUpdatedAt = $summary['wallet_updated_at'] ?? null;
?>
<div class="mb-4">
    <h1 class="h2 fw-bold mb-1">Xin chào, <?= e($currentUser['full_name'] ?? 'Sinh viên') ?></h1>
    <p class="text-secondary mb-0">
        Lớp <?= e($currentUser['class_name'] ?? '—') ?> •
        <?= e(Labels::get('study_status', $currentUser['study_status'] ?? 'STUDYING')) ?>
    </p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <a href="/sinh-vien/thu-tuc" class="text-decoration-none d-block h-100">
            <div class="mingu-stat-card">
                <div class="mingu-stat-label">Yêu cầu đang xử lý</div>
                <div class="mingu-stat-value"><?= (int) ($summary['active_procedures'] ?? 0) ?></div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="/sinh-vien/su-kien" class="text-decoration-none d-block h-100">
            <div class="mingu-stat-card">
                <div class="mingu-stat-label">Sự kiện sắp diễn ra</div>
                <div class="mingu-stat-value"><?= (int) ($summary['upcoming_events'] ?? 0) ?></div>
                <?php if (!empty($summary['next_event'])): ?>
                    <div class="small text-muted mt-1 text-truncate">
                        Gần nhất: <?= e($summary['next_event']['name']) ?> (<?= e(format_date($summary['next_event']['event_time'])) ?>)
                    </div>
                <?php endif; ?>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="/sinh-vien/vi" class="text-decoration-none d-block h-100">
            <div class="mingu-stat-card">
                <div class="mingu-stat-label">Số dư ví hiện tại</div>
                <div class="mingu-stat-value"><?= e(format_vnd($summary['wallet_balance'] ?? 0)) ?></div>
                <div class="small text-muted mt-1">
                    <?php if ($walletUpdatedAt): ?>
                        Cập nhật lúc <?= e(format_datetime((string) $walletUpdatedAt)) ?>
                    <?php else: ?>
                        Chưa có giao dịch nạp/rút ví
                    <?php endif; ?>
                </div>
            </div>
        </a>
    </div>
</div>

<h2 class="h5 fw-bold mb-3">Hoạt động gần đây</h2>
<div class="mingu-table-wrap">
    <table class="table mingu-table">
        <thead>
            <tr>
                <th>Nhóm</th>
                <th>Nội dung</th>
                <th>Ngày tạo</th>
                <th class="text-end">Trạng thái</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($summary['activities'])): ?>
                <tr>
                    <td colspan="4" class="text-center text-muted py-4">Chưa có hoạt động nào.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($summary['activities'] as $act): ?>
                    <tr>
                        <td><span class="mingu-badge badge-soft-neutral"><?= e($act['module']) ?></span></td>
                        <td class="fw-medium"><?= e($act['title']) ?></td>
                        <td class="text-muted"><?= e(format_date($act['created_at'])) ?></td>
                        <td class="text-end">
                            <span class="mingu-badge <?= e(Labels::badgeClass($act['status'])) ?>">
                                <?= e(Labels::get($act['label_group'], $act['status'])) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
