<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
use App\Services\AccountService;
use App\Services\TaskService;
/** @var array<int, array<string, mixed>> $rows */
/** @var int $total */
/** @var int $page */
/** @var int $totalPages */
/** @var array<string, string> $filters */
$baseUrl = '/quan-tri/thu-hoi-viec?' . http_build_query(array_filter($filters));
?>
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Thu hồi việc đã nhận</h1>
    <p class="text-secondary mb-0">
        Danh sách các công việc đang ở trạng thái <strong>Đã nhận</strong> (<?= (int) $total ?> việc).
        Quản trị viên có thể thu hồi để trả việc lại danh sách chung.
    </p>
</div>

<form method="get" action="/quan-tri/thu-hoi-viec" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="field" class="form-select rounded-pill">
            <option value="">Tất cả lĩnh vực</option>
            <?php foreach (AccountService::MANAGED_FIELDS as $f): ?>
                <option value="<?= e($f) ?>" <?= ($filters['field'] ?? '') === $f ? 'selected' : '' ?>>
                    <?= e(Labels::get('managed_field', $f)) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <select name="task_type" class="form-select rounded-pill">
            <option value="">Tất cả loại việc</option>
            <?php foreach (TaskService::TASK_TYPES as $tt): ?>
                <option value="<?= e($tt) ?>" <?= ($filters['task_type'] ?? '') === $tt ? 'selected' : '' ?>>
                    <?= e(Labels::get('task_type', $tt)) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn mingu-btn-dark mingu-btn-pill w-100">Lọc</button>
    </div>
</form>

<div class="mingu-table-wrap">
    <table class="table mingu-table">
        <thead>
            <tr>
                <th>Mã việc</th>
                <th>Lĩnh vực</th>
                <th>Loại việc</th>
                <th>Đối tượng</th>
                <th>Người phụ trách</th>
                <th>Thời điểm nhận</th>
                <th class="text-end">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">Không có công việc nào đang được nhận.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td class="fw-semibold">#<?= (int) $row['id'] ?></td>
                        <td><?= e(Labels::get('managed_field', $row['field'])) ?></td>
                        <td><?= e(Labels::get('task_type', $row['task_type'])) ?></td>
                        <td>#<?= (int) $row['reference_id'] ?></td>
                        <td>
                            <div class="fw-medium"><?= e($row['manager_name'] ?? '—') ?></div>
                            <div class="small text-muted"><?= e($row['manager_email'] ?? '') ?></div>
                        </td>
                        <td class="text-muted"><?= e(format_datetime($row['claimed_at'])) ?></td>
                        <td class="text-end">
                            <form action="/quan-tri/thu-hoi-viec/<?= (int) $row['id'] ?>" method="post" class="d-inline">
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3"
                                        data-confirm="Thu hồi công việc #<?= (int) $row['id'] ?> từ <?= e($row['manager_name'] ?? 'quản lý') ?> và trả lại danh sách chung?"
                                        data-confirm-title="Xác nhận thu hồi việc">
                                    Thu hồi việc
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require APP_ROOT . '/app/views/components/pagination.php'; ?>
