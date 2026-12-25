<?php
declare(strict_types=1);
use App\Core\Labels;
/** @var array<string, mixed> $currentUser */
/** @var array<string, mixed> $summary */
$st = $summary['stats'] ?? [];
?>
<div class="mb-4">
    <h1 class="h2 fw-bold mb-1">Xin chào, <?= e($currentUser['full_name'] ?? 'Quản trị viên') ?></h1>
    <p class="text-secondary mb-0">Quản trị viên hệ thống Mingu</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <a href="/quan-tri/tai-khoan" class="text-decoration-none">
            <div class="mingu-stat-card">
                <div class="mingu-stat-label">Tài khoản đang hoạt động</div>
                <div class="mingu-stat-value"><?= (int) ($st['active_total'] ?? 0) ?></div>
                <div class="small text-muted mt-1">
                    <?= (int) ($st['active_students'] ?? 0) ?> sinh viên, <?= (int) ($st['active_managers'] ?? 0) ?> quản lý
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="/quan-tri/tai-khoan?status=LOCKED" class="text-decoration-none">
            <div class="mingu-stat-card">
                <div class="mingu-stat-label">Tài khoản bị khóa</div>
                <div class="mingu-stat-value"><?= (int) ($st['locked_total'] ?? 0) ?></div>
                <div class="small text-muted mt-1">
                    <?= (int) ($st['locked_students'] ?? 0) ?> sinh viên, <?= (int) ($st['locked_managers'] ?? 0) ?> quản lý
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="/quan-tri/bao-cao" class="text-decoration-none">
            <div class="mingu-stat-card">
                <div class="mingu-stat-label">Báo cáo</div>
                <div class="mingu-stat-value"><?= (int) ($summary['pending_count'] ?? 0) ?></div>
                <div class="small text-muted mt-1">Báo cáo chờ xét duyệt</div>
            </div>
        </a>
    </div>
</div>

<h2 class="h5 fw-bold mb-3">Báo cáo chờ xét duyệt</h2>
<div class="mingu-table-wrap">
    <table class="table mingu-table">
        <thead>
            <tr>
                <th>Tiêu đề</th>
                <th>Lĩnh vực</th>
                <th>Đối tượng</th>
                <th>Ngày gửi</th>
                <th>Trạng thái</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($summary['pending_reports'])): ?>
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">Chưa có báo cáo nào đang chờ xét duyệt.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($summary['pending_reports'] as $r): ?>
                    <tr>
                        <td class="fw-medium"><?= e($r['title']) ?></td>
                        <td><?= e(Labels::get('report_field', $r['field'])) ?></td>
                        <td><?= e(Labels::get('reported_type', $r['reported_type'])) ?></td>
                        <td class="text-muted"><?= e(format_datetime($r['created_at'])) ?></td>
                        <td>
                            <span class="mingu-badge <?= e(Labels::badgeClass($r['status'])) ?>">
                                <?= e(Labels::get('report_status', $r['status'])) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
