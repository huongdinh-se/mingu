<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Core\Labels;
use App\Services\ReportService;
/** @var array<int, array<string, mixed>> $reports */
/** @var array<string, array<int, array{id: int, label: string}>> $targetOptions */
$targetOptions = $targetOptions ?? [];
?>
<div class="mb-4">
    <div class="small text-muted mb-1">Sinh viên / Báo cáo vi phạm</div>
    <h1 class="h3 fw-bold mb-1">Gửi &amp; Theo dõi báo cáo vi phạm</h1>
    <p class="text-secondary mb-0">Báo cáo bài viết, bình luận, đánh giá, sản phẩm, tài liệu, sự kiện, thủ tục hoặc tài khoản. <em>(Riêng chưa nhận được hàng mua bán là tranh chấp đơn hàng.)</em></p>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="mingu-card">
            <h5 class="fw-bold mb-3">Gửi báo cáo mới</h5>
            <form action="/sinh-vien/bao-cao" method="post" enctype="multipart/form-data">
                <?= Csrf::field() ?>
                <div class="mb-2"><label class="form-label small fw-semibold">Tiêu đề *</label><input type="text" name="title" class="form-control form-control-sm rounded-3" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Lĩnh vực</label>
                        <select name="field" class="form-select form-select-sm rounded-3">
                            <?php foreach (ReportService::FIELDS as $f): ?><option value="<?= e($f) ?>"><?= e(Labels::get('report_field', $f)) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Loại đối tượng</label>
                        <select name="reported_type" id="reportedTypeSelect" class="form-select form-select-sm rounded-3">
                            <?php foreach (ReportService::TARGET_TYPES as $t): ?><option value="<?= e($t) ?>"><?= e(Labels::get('reported_type', $t)) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold" for="reportedIdSelect">Đối tượng bị báo cáo *</label>
                    <select name="reported_id" id="reportedIdSelect" class="form-select form-select-sm rounded-3" required>
                        <option value="">Chọn đối tượng...</option>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Mô tả chi tiết *</label><textarea name="description" rows="3" class="form-control form-control-sm rounded-3" required></textarea></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Đường dẫn đính kèm</label><input type="url" name="attachment_link" class="form-control form-control-sm rounded-3" placeholder="https://..."></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Tệp minh chứng</label><input type="file" name="attachment" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="form-control form-control-sm rounded-3"></div>
                <button type="submit" class="btn mingu-btn-navy mingu-btn-pill btn-sm w-100">Gửi báo cáo</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <h5 class="fw-bold mb-2">Báo cáo của tôi (<?= count($reports) ?>)</h5>
        <div class="mingu-table-wrap">
            <table class="table mingu-table">
                <thead><tr><th>Tiêu đề</th><th>Đối tượng</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
                <tbody>
                    <?php if (empty($reports)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Bạn chưa gửi báo cáo nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($reports as $r): ?>
                            <tr>
                                <td class="small"><strong><?= e($r['title']) ?></strong><div class="text-muted"><?= e(format_datetime($r['created_at'])) ?></div></td>
                                <td class="small"><?= e(Labels::get('reported_type', $r['reported_type'])) ?> #<?= (int) $r['reported_id'] ?></td>
                                <td><span class="mingu-badge <?= e(Labels::badgeClass($r['status'])) ?>"><?= e(Labels::get('report_status', $r['status'])) ?></span></td>
                                <td class="text-end">
                                    <?php if ($r['status'] === 'PENDING'): ?>
                                        <form action="/sinh-vien/bao-cao/<?= (int) $r['id'] ?>/huy" method="post" class="d-inline">
                                            <?= Csrf::field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-confirm="Hủy báo cáo #<?= (int) $r['id'] ?>?">Hủy báo cáo</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="small text-muted">Đã khóa</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const typeSelect = document.getElementById('reportedTypeSelect');
    const idSelect = document.getElementById('reportedIdSelect');
    if (!typeSelect || !idSelect) return;

    const optionsMap = <?= json_encode($targetOptions, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    const populate = () => {
        const type = typeSelect.value;
        const list = Array.isArray(optionsMap[type]) ? optionsMap[type] : [];
        idSelect.textContent = '';

        if (list.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'Không có đối tượng khả dụng';
            idSelect.appendChild(opt);
            return;
        }

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Chọn đối tượng...';
        idSelect.appendChild(placeholder);

        list.forEach((item) => {
            const opt = document.createElement('option');
            opt.value = String(item.id);
            opt.textContent = item.label;
            idSelect.appendChild(opt);
        });
    };

    typeSelect.addEventListener('change', populate);
    populate();
});
</script>
