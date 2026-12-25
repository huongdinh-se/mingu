/* Mingu shared UI interactions (sidebar drawer, AI panel toggle, confirm modal) */
document.addEventListener('DOMContentLoaded', () => {
    // Mobile sidebar toggle
    const sidebar = document.getElementById('minguSidebar');
    const toggle = document.getElementById('sidebarToggle');
    const backdrop = document.getElementById('sidebarBackdrop');

    const closeSidebar = () => {
        sidebar?.classList.remove('open');
        backdrop?.classList.remove('open');
    };

    toggle?.addEventListener('click', () => {
        sidebar?.classList.toggle('open');
        backdrop?.classList.toggle('open');
    });
    backdrop?.addEventListener('click', closeSidebar);

    // Global confirmation modal for forms/buttons with data-confirm="..."
    const modalEl = document.getElementById('minguConfirmModal');
    if (modalEl && window.bootstrap) {
        const modal = new bootstrap.Modal(modalEl);
        const titleEl = document.getElementById('minguConfirmTitle');
        const bodyEl = document.getElementById('minguConfirmBody');
        const okBtn = document.getElementById('minguConfirmOk');
        let pendingForm = null;
        let pendingHref = null;

        document.addEventListener('click', (ev) => {
            const trigger = ev.target.closest('[data-confirm]');
            if (!trigger) return;

            ev.preventDefault();
            pendingForm = trigger.closest('form');
            pendingHref = trigger.getAttribute('href');
            if (titleEl) titleEl.textContent = trigger.getAttribute('data-confirm-title') || 'Xác nhận thao tác';
            if (bodyEl) bodyEl.textContent = trigger.getAttribute('data-confirm') || 'Bạn có chắc chắn muốn thực hiện thao tác này?';
            modal.show();
        });

        okBtn?.addEventListener('click', () => {
            modal.hide();
            if (pendingForm) {
                const form = pendingForm;
                pendingForm = null;
                form.submit();
            } else if (pendingHref) {
                const href = pendingHref;
                pendingHref = null;
                window.location.href = href;
            }
        });
    }
});
