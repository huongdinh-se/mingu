<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
use App\Services\ReportService;
/** @var array<int, array<string, mixed>> $reports */
/** @var array<string, string> $filters */
?>
<div class="mb-4">
    <div class="small text-muted mb-1">Quản trị hệ thống / Báo cáo</div>
    <h1 class="h3 fw-bold mb-1">Xử lý báo cáo vi phạm</h1>
    <p class="text-secondary mb-0">Duyệt để xử lý tự động theo loại đối tượng, hoặc từ chối để giữ nguyên nội dung. Báo cáo đã xử lý sẽ bị khóa.</p>
</div>

<form method="get" action="/quan-tri/bao-cao" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="status" class="form-select rounded-pill">
            <option value="">Tất cả trạng thái</option>
            <option value="PENDING" <?= ($filters['status'] ?? '') === 'PENDING' ? 'selected' : '' ?>>Đang xét duyệt</option>
            <option value="APPROVED" <?= ($filters['status'] ?? '') === 'APPROVED' ? 'selected' : '' ?>>Đã duyệt</option>
            <option value="REJECTED" <?= ($filters['status'] ?? '') === 'REJECTED' ? 'selected' : '' ?>>Từ chối</option>
            <option value="CANCELLED" <?= ($filters['status'] ?? '') === 'CANCELLED' ? 'selected' : '' ?>>Đã hủy</option>
        </select>
    </div>
    <div class="col-md-3">
        <select name="field" class="form-select rounded-pill">
            <option value="">Tất cả lĩnh vực</option>
            <?php foreach (ReportService::FIELDS as $f): ?><option value="<?= e($f) ?>" <?= ($filters['field'] ?? '') === $f ? 'selected' : '' ?>><?= e(Labels::get('report_field', $f)) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2"><button type="submit" class="btn mingu-btn-dark mingu-btn-pill w-100">Lọc</button></div>
</form>

<div class="d-flex flex-column gap-3">
    <?php if (empty($reports)): ?>
        <div class="mingu-card text-center text-muted py-4">Không có báo cáo nào phù hợp.</div>
    <?php else: ?>
        <?php foreach ($reports as $r): ?>
            <div class="mingu-card">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <div class="fw-bold">#<?= (int) $r['id'] ?> — <?= e($r['title']) ?></div>
                        <div class="small text-muted">
                            Người gửi: <strong><?= e($r['reporter_name']) ?></strong> (<?= e($r['reporter_email']) ?>) •
                            <?= e(Labels::get('report_field', $r['field'])) ?> •
                            <?= e(format_datetime($r['created_at'])) ?>
                        </div>
                    </div>
                    <span class="mingu-badge <?= e(Labels::badgeClass($r['status'])) ?>"><?= e(Labels::get('report_status', $r['status'])) ?></span>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <div class="small bg-light p-2 rounded-3 border h-100">
                            <strong>Mô tả vi phạm:</strong><br><?= nl2br(e($r['description'])) ?>
                            <?php if (!empty($r['attachment_file_url'])): ?><div class="mt-1"><a href="<?= e($r['attachment_file_url']) ?>" target="_blank" rel="noopener">Tệp đính kèm</a></div><?php endif; ?>
                            <?php if (!empty($r['attachment_link'])): ?><div class="mt-1"><a href="<?= e($r['attachment_link']) ?>" target="_blank" rel="noopener"><?= e($r['attachment_link']) ?></a></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="small bg-light p-2 rounded-3 border h-100">
                            <strong>Đối tượng bị báo cáo (<?= e(Labels::get('reported_type', $r['reported_type'])) ?> #<?= (int) $r['reported_id'] ?>):</strong><br>
                            <?= e($r['target_preview'] ?? '') ?>
                        </div>
                    </div>
                </div>
                <?php if ($r['status'] === 'PENDING'): ?>
                    <div class="d-flex flex-wrap gap-2 justify-content-end">
                        <form action="/quan-tri/bao-cao/<?= (int) $r['id'] ?>/xu-ly" method="post" class="d-inline-flex gap-2">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="decision" value="approve">
                            <?php if ($r['reported_type'] === 'POST'): ?>
                                <select name="post_action" class="form-select form-select-sm rounded-pill" style="width:auto;">
                                    <option value="HIDE">Ẩn bài viết</option>
                                    <option value="DELETE">Xóa bài viết</option>
                                </select>
                            <?php endif; ?>
                            <button type="submit" class="btn btn-sm btn-success rounded-pill px-3" data-confirm="Duyệt báo cáo #<?= (int) $r['id'] ?> và xử lý đối tượng vi phạm?">Duyệt</button>
                        </form>
                        <form action="/quan-tri/bao-cao/<?= (int) $r['id'] ?>/xu-ly" method="post" class="d-inline">
                            <?= Csrf::field() ?><input type="hidden" name="decision" value="reject">
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-confirm="Từ chối báo cáo #<?= (int) $r['id'] ?>? Nội dung gốc sẽ được giữ nguyên.">Từ chối</button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="small text-muted text-end">Đã khóa<?= !empty($r['handler_name']) ? ' • Người xử lý: ' . e($r['handler_name']) : '' ?></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
