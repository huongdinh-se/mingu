<?php
declare(strict_types=1);
?>
<button type="button" class="mingu-ai-fab" id="aiDrawerToggle" aria-label="Mở trợ lý AI Mingu" title="Trợ lý AI Mingu">
    <img src="/library/images/mingu_icon.png" alt="Trợ lý AI Mingu">
</button>

<aside class="mingu-ai-drawer" id="aiDrawer" aria-hidden="true">
    <div class="mingu-ai-header">
        <div class="d-flex align-items-center gap-2">
            <img src="/library/images/mingu_icon.png" alt="Mingu" width="36" height="36" style="object-fit:contain;">
            <div>
                <div class="fw-bold lh-sm">mingu</div>
                <div class="small text-muted">Để mình giúp bạn giải đáp thắc mắc nhé!</div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-1">
            <button type="button" class="btn btn-sm btn-link text-muted p-1" id="aiResetBtn" title="Cuộc trò chuyện mới">
                <i class="bi bi-arrow-clockwise fs-5"></i>
            </button>
            <button type="button" class="btn-close" id="aiDrawerClose" aria-label="Đóng trợ lý AI"></button>
        </div>
    </div>
    <div class="mingu-ai-messages" id="aiMessages"></div>
    <form class="mingu-ai-input-bar" id="aiChatForm">
        <input type="text" id="aiChatInput" placeholder="Hỏi trợ lý AI mingu..." maxlength="1000" autocomplete="off" required>
        <button type="submit" class="mingu-ai-send" id="aiChatSend" aria-label="Gửi">
            <i class="bi bi-send-fill"></i>
        </button>
    </form>
</aside>
