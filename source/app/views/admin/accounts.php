<?php
declare(strict_types=1);
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Labels;
use App\Services\AccountService;
/** @var array<int, array<string, mixed>> $rows */
/** @var int $total */
/** @var int $page */
/** @var int $totalPages */
/** @var array<string, string> $filters */
/** @var array<string, string> $errors */
/** @var array<string, mixed> $oldMgr */
$baseUrl = '/quan-tri/tai-khoan?' . http_build_query(array_filter($filters));
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Quản lý tài khoản</h1>
        <p class="text-secondary mb-0">Tạo tài khoản quản lý, gán lĩnh vực phụ trách, khóa và mở khóa tài khoản (<?= (int) $total ?> tài khoản).</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <form method="get" action="/quan-tri/tai-khoan" class="row g-2 mb-3">
            <div class="col-md-5">
                <input type="text" name="q" class="form-control rounded-pill" placeholder="Tìm họ tên, email VKU..." value="<?= e($filters['q'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <select name="role" class="form-select rounded-pill">
                    <option value="">Tất cả vai trò</option>
                    <option value="STUDENT" <?= ($filters['role'] ?? '') === 'STUDENT' ? 'selected' : '' ?>>Sinh viên</option>
                    <option value="MANAGER" <?= ($filters['role'] ?? '') === 'MANAGER' ? 'selected' : '' ?>>Quản lý</option>
                    <option value="ADMIN" <?= ($filters['role'] ?? '') === 'ADMIN' ? 'selected' : '' ?>>Quản trị viên</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select rounded-pill">
                    <option value="">Trạng thái</option>
                    <option value="ACTIVE" <?= ($filters['status'] ?? '') === 'ACTIVE' ? 'selected' : '' ?>>Hoạt động</option>
                    <option value="LOCKED" <?= ($filters['status'] ?? '') === 'LOCKED' ? 'selected' : '' ?>>Khóa</option>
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
                        <th>Họ và tên</th>
                        <th>Email VKU</th>
                        <th>Vai trò / Phạm vi</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Không tìm thấy tài khoản phù hợp.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($row['full_name']) ?></td>
                                <td class="text-secondary"><?= e($row['vku_email']) ?></td>
                                <td>
                                    <?= e(Labels::get('role', $row['role'])) ?>
                                    <?php if (!empty($row['managed_field'])): ?>
                                        <div class="small text-muted"><?= e(Labels::get('managed_field', $row['managed_field'])) ?></div>
                                    <?php elseif (!empty($row['class_name'])): ?>
                                        <div class="small text-muted"><?= e($row['class_name']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="mingu-badge <?= e(Labels::badgeClass($row['status'])) ?>">
                                        <?= e(Labels::get('account_status', $row['status'])) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <?php if ((int) $row['id'] !== (int) Auth::id()): ?>
                                        <form action="/quan-tri/tai-khoan/<?= (int) $row['id'] ?>/trang-thai" method="post" class="d-inline">
                                            <?= Csrf::field() ?>
                                            <?php if ($row['status'] === 'ACTIVE'): ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3"
                                                        data-confirm="Khóa tài khoản <?= e($row['vku_email']) ?>? Tài khoản bị khóa sẽ không thể đăng nhập."
                                                        data-confirm-title="Xác nhận khóa tài khoản">
                                                    Khóa
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3"
                                                        data-confirm="Mở khóa tài khoản <?= e($row['vku_email']) ?>?"
                                                        data-confirm-title="Xác nhận mở khóa">
                                                    Mở khóa
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    <?php else: ?>
                                        <span class="small text-muted">Bạn</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php require APP_ROOT . '/app/views/components/pagination.php'; ?>
    </div>

    <div class="col-xl-4">
        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Tạo tài khoản quản lý</h5>
            <form action="/quan-tri/tai-khoan/tao-quan-ly" method="post" novalidate>
                <?= Csrf::field() ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                    <input type="text" name="full_name" class="form-control rounded-3 <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                           value="<?= e($oldMgr['full_name'] ?? '') ?>" required>
                    <?php if (isset($errors['full_name'])): ?><div class="invalid-feedback"><?= e($errors['full_name']) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email VKU <span class="text-danger">*</span></label>
                    <input type="email" name="vku_email" class="form-control rounded-3 <?= isset($errors['vku_email']) ? 'is-invalid' : '' ?>"
                           value="<?= e($oldMgr['vku_email'] ?? '') ?>" placeholder="ql_xxx@vku.udn.vn" required>
                    <?php if (isset($errors['vku_email'])): ?><div class="invalid-feedback"><?= e($errors['vku_email']) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Mật khẩu <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control rounded-3 <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                           placeholder="Tối thiểu 8 ký tự" required>
                    <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">Lĩnh vực phụ trách <span class="text-danger">*</span></label>
                    <select name="managed_field" class="form-select rounded-3 <?= isset($errors['managed_field']) ? 'is-invalid' : '' ?>" required>
                        <option value="">-- Chọn lĩnh vực --</option>
                        <?php foreach (AccountService::MANAGED_FIELDS as $field): ?>
                            <option value="<?= e($field) ?>" <?= ($oldMgr['managed_field'] ?? '') === $field ? 'selected' : '' ?>>
                                <?= e(Labels::get('managed_field', $field)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['managed_field'])): ?><div class="invalid-feedback"><?= e($errors['managed_field']) ?></div><?php endif; ?>
                </div>
                <button type="submit" class="btn mingu-btn-navy mingu-btn-pill w-100">Tạo tài khoản quản lý</button>
            </form>
        </div>
    </div>
</div>
