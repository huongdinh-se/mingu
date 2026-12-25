<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
use App\Services\TaskService;
/** @var string $managedField */
/** @var string $scope */
/** @var array<int, array<string, mixed>> $rows */
/** @var int $total */
/** @var int $page */
/** @var int $totalPages */
/** @var int $openCount */
/** @var int $mineCount */
/** @var array<string, string> $filters */
$baseUrl = '/quan-ly/viec-chung?' . http_build_query(array_filter($filters));
?>
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Danh sách việc chung — Lĩnh vực <?= e(Labels::get('managed_field', $managedField)) ?></h1>
    <p class="text-secondary mb-0">
        Khi nhấn <strong>Nhận việc</strong>, công việc sẽ chuyển sang trạng thái <strong>Đã nhận</strong> và thuộc về bạn.
        Việc đã nhận quá 2 ngày chưa xử lý sẽ tự động quay lại danh sách chung.
    </p>
</div>

<div class="alert alert-info d-flex align-items-center gap-2 rounded-3 py-2 small mb-3">
    <i class="bi bi-info-circle-fill"></i>
    <span>Bạn chỉ thấy và xử lý được các công việc thuộc lĩnh vực <strong><?= e(Labels::get('managed_field', $managedField)) ?></strong>.</span>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?= $scope === 'open' ? 'active fw-semibold text-dark' : 'text-secondary' ?>"
           href="/quan-ly/viec-chung?scope=open">
            Việc chung (<?= (int) $openCount ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $scope === 'mine' ? 'active fw-semibold text-dark' : 'text-secondary' ?>"
           href="/quan-ly/viec-chung?scope=mine">
            Việc của tôi (<?= (int) $mineCount ?>)
        </a>
    </li>
</ul>

<form method="get" action="/quan-ly/viec-chung" class="row g-2 mb-3">
    <input type="hidden" name="scope" value="<?= e($scope) ?>">
    <div class="col-md-4">
        <select name="task_type" class="form-select rounded-pill">
            <option value="">Loại việc: Tất cả</option>
            <?php foreach (TaskService::TASK_TYPES as $tt): ?>
                <option value="<?= e($tt) ?>" <?= ($filters['task_type'] ?? '') === $tt ? 'selected' : '' ?>>
                    <?= e(Labels::get('task_type', $tt)) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if ($scope === 'mine'): ?>
        <div class="col-md-3">
            <select name="status" class="form-select rounded-pill">
                <option value="">Trạng thái: Tất cả</option>
                <option value="CLAIMED" <?= ($filters['status'] ?? '') === 'CLAIMED' ? 'selected' : '' ?>>Đã nhận</option>
                <option value="DONE" <?= ($filters['status'] ?? '') === 'DONE' ? 'selected' : '' ?>>Đã xử lý</option>
                <option value="CANCELLED" <?= ($filters['status'] ?? '') === 'CANCELLED' ? 'selected' : '' ?>>Đã hủy</option>
            </select>
        </div>
    <?php endif; ?>
    <div class="col-md-2">
        <button type="submit" class="btn mingu-btn-dark mingu-btn-pill w-100">Lọc</button>
    </div>
</form>

<div class="mingu-table-wrap">
    <table class="table mingu-table">
        <thead>
            <tr>
                <th>Mã việc</th>
                <th>Loại việc</th>
                <th>Đối tượng cần xử lý</th>
                <th>Trạng thái</th>
                <th>Thời điểm nhận</th>
                <th class="text-end">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                        <?= $scope === 'open' ? 'Hiện không có việc nào đang chờ nhận.' : 'Bạn chưa nhận công việc nào.' ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td class="fw-semibold">#<?= (int) $row['id'] ?></td>
                        <td><?= e(Labels::get('task_type', $row['task_type'])) ?></td>
                        <td><?= e(Labels::get('task_type', $row['task_type'])) ?> #<?= (int) $row['reference_id'] ?></td>
                        <td>
                            <span class="mingu-badge <?= e(Labels::badgeClass($row['status'])) ?>">
                                <?= e(Labels::get('task_status', $row['status'])) ?>
                            </span>
                        </td>
                        <td class="text-muted"><?= e(format_datetime($row['claimed_at'])) ?></td>
                        <td class="text-end">
                            <?php if ($scope === 'open' && $row['status'] === 'OPEN'): ?>
                                <form action="/quan-ly/viec-chung/<?= (int) $row['id'] ?>/nhan" method="post" class="d-inline">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="btn btn-sm mingu-btn-navy mingu-btn-pill px-3"
                                            data-confirm="Nhận xử lý công việc #<?= (int) $row['id'] ?>? Việc sẽ được gán cho bạn trong tối đa 2 ngày."
                                            data-confirm-title="Xác nhận nhận việc">
                                        Nhận việc
                                    </button>
                                </form>
                            <?php elseif ($scope === 'mine'): ?>
                                <a href="<?= e(TaskService::detailUrlForTask($row)) ?>" class="btn btn-sm mingu-btn-outline rounded-pill px-3">
                                    Mở xử lý
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require APP_ROOT . '/app/views/components/pagination.php'; ?>
