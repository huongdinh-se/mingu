<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
use App\Services\AccountService;
/** @var array<int, array<string, mixed>> $students */
/** @var array<int, array<string, mixed>> $faculties */
/** @var array<int, array<string, mixed>> $advisors */
/** @var array<int, array<string, mixed>> $classes */
/** @var array<string, mixed> $filters */
?>
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Dữ liệu học vụ &amp; Cập nhật sinh viên</h1>
    <p class="text-secondary mb-0">Cập nhật lớp, tình trạng học của sinh viên và quản lý khoa, lớp, giảng viên hướng dẫn (chỉ dữ liệu tham khảo).</p>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h5 fw-bold mb-0">Cập nhật sinh viên</h2>
        </div>
        <form method="get" action="/quan-tri/hoc-vu" class="row g-2 mb-3">
            <div class="col-md-5">
                <input type="text" name="q" class="form-control rounded-pill" placeholder="Tìm họ tên, email..." value="<?= e($filters['q'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <select name="class_room_id" class="form-select rounded-pill">
                    <option value="">Tất cả lớp</option>
                    <?php foreach ($classes as $cls): ?>
                        <option value="<?= (int) $cls['id'] ?>" <?= ((int) ($filters['class_room_id'] ?? 0) === (int) $cls['id']) ? 'selected' : '' ?>>
                            <?= e($cls['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="study_status" class="form-select rounded-pill">
                    <option value="">Tình trạng</option>
                    <?php foreach (AccountService::STUDY_STATUSES as $st): ?>
                        <option value="<?= e($st) ?>" <?= ($filters['study_status'] ?? '') === $st ? 'selected' : '' ?>>
                            <?= e(Labels::get('study_status', $st)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn mingu-btn-dark mingu-btn-pill w-100">Lọc</button>
            </div>
        </form>

        <div class="mingu-table-wrap mb-4">
            <table class="table mingu-table">
                <thead>
                    <tr>
                        <th>Sinh viên</th>
                        <th>Lớp</th>
                        <th>Tình trạng học</th>
                        <th class="text-end">Lưu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Không có sinh viên nào phù hợp.</td></tr>
                    <?php else: ?>
                        <?php foreach ($students as $s): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e($s['full_name']) ?></div>
                                    <div class="small text-muted"><?= e($s['vku_email']) ?></div>
                                </td>
                                <td colspan="3">
                                    <form action="/quan-tri/hoc-vu/sinh-vien/<?= (int) $s['id'] ?>" method="post" class="d-flex gap-2 align-items-center flex-wrap">
                                        <?= Csrf::field() ?>
                                        <select name="class_room_id" class="form-select form-select-sm rounded-pill" style="width:auto;min-width:120px;">
                                            <?php foreach ($classes as $cls): ?>
                                                <option value="<?= (int) $cls['id'] ?>" <?= ((int) $s['class_room_id'] === (int) $cls['id']) ? 'selected' : '' ?>>
                                                    <?= e($cls['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select name="study_status" class="form-select form-select-sm rounded-pill" style="width:auto;min-width:140px;">
                                            <?php foreach (AccountService::STUDY_STATUSES as $st): ?>
                                                <option value="<?= e($st) ?>" <?= $s['study_status'] === $st ? 'selected' : '' ?>>
                                                    <?= e(Labels::get('study_status', $st)) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm mingu-btn-outline rounded-pill px-3 ms-auto">Cập nhật</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h2 class="h5 fw-bold mb-2">Danh sách lớp học (<?= count($classes) ?>)</h2>
        <div class="mingu-table-wrap">
            <table class="table mingu-table">
                <thead><tr><th>Lớp</th><th>Khoa</th><th>GV hướng dẫn</th><th class="text-end">SV</th></tr></thead>
                <tbody>
                    <?php foreach ($classes as $c): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($c['name']) ?></td>
                            <td><?= e($c['faculty_name']) ?></td>
                            <td><?= e($c['advisor_name']) ?></td>
                            <td class="text-end"><?= (int) $c['student_count'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-xl-5 d-flex flex-column gap-4">
        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Thêm / Sửa Khoa</h5>
            <form action="/quan-tri/hoc-vu/khoa" method="post" class="d-flex gap-2 mb-3">
                <?= Csrf::field() ?>
                <input type="text" name="name" class="form-control rounded-3" placeholder="Tên khoa mới" required>
                <button type="submit" class="btn mingu-btn-dark mingu-btn-pill px-3 text-nowrap">Thêm</button>
            </form>
            <div class="d-flex flex-column gap-2">
                <?php foreach ($faculties as $f): ?>
                    <form action="/quan-tri/hoc-vu/khoa" method="post" class="d-flex gap-2 align-items-center">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                        <input type="text" name="name" class="form-control form-control-sm rounded-3" value="<?= e($f['name']) ?>" required>
                        <button type="submit" class="btn btn-sm mingu-btn-outline rounded-pill px-3">Lưu</button>
                    </form>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Thêm / Sửa Giảng viên hướng dẫn</h5>
            <form action="/quan-tri/hoc-vu/giang-vien" method="post" class="d-flex gap-2 mb-3">
                <?= Csrf::field() ?>
                <input type="text" name="full_name" class="form-control rounded-3" placeholder="Họ tên giảng viên" required>
                <button type="submit" class="btn mingu-btn-dark mingu-btn-pill px-3 text-nowrap">Thêm</button>
            </form>
            <div class="d-flex flex-column gap-2">
                <?php foreach ($advisors as $ad): ?>
                    <form action="/quan-tri/hoc-vu/giang-vien" method="post" class="d-flex gap-2 align-items-center">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="id" value="<?= (int) $ad['id'] ?>">
                        <input type="text" name="full_name" class="form-control form-control-sm rounded-3" value="<?= e($ad['full_name']) ?>" required>
                        <button type="submit" class="btn btn-sm mingu-btn-outline rounded-pill px-3">Lưu</button>
                    </form>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Thêm lớp học</h5>
            <form action="/quan-tri/hoc-vu/lop" method="post">
                <?= Csrf::field() ?>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Tên lớp</label>
                    <input type="text" name="name" class="form-control rounded-3" placeholder="VD: CNTT24A" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Khoa trực thuộc</label>
                    <select name="faculty_id" class="form-select rounded-3" required>
                        <?php foreach ($faculties as $f): ?>
                            <option value="<?= (int) $f['id'] ?>"><?= e($f['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Giảng viên hướng dẫn</label>
                    <select name="advisor_id" class="form-select rounded-3" required>
                        <?php foreach ($advisors as $ad): ?>
                            <option value="<?= (int) $ad['id'] ?>"><?= e($ad['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn mingu-btn-navy mingu-btn-pill w-100">Lưu lớp</button>
            </form>
        </div>
    </div>
</div>
