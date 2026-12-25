<?php
declare(strict_types=1);
?>
<div class="modal fade" id="minguConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="minguConfirmTitle">Xác nhận thao tác</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body text-secondary" id="minguConfirmBody">
                Bạn có chắc chắn muốn thực hiện thao tác này không?
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn mingu-btn-outline mingu-btn-pill px-4" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn mingu-btn-navy mingu-btn-pill px-4" id="minguConfirmOk">Xác nhận</button>
            </div>
        </div>
    </div>
</div>
