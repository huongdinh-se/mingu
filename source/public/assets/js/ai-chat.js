/* Mingu Gemini AI Assistant drawer client (zero API key in browser; talks only to PHP backend) */
document.addEventListener('DOMContentLoaded', () => {
    const drawer = document.getElementById('aiDrawer');
    const toggle = document.getElementById('aiDrawerToggle');
    const closeBtn = document.getElementById('aiDrawerClose');
    const resetBtn = document.getElementById('aiResetBtn');
    const messagesEl = document.getElementById('aiMessages');
    const form = document.getElementById('aiChatForm');
    const input = document.getElementById('aiChatInput');
    const sendBtn = document.getElementById('aiChatSend');

    if (!drawer || !messagesEl || !form || !input || !sendBtn) return;

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') || '' : '';

    const showEmptyHint = () => {
        messagesEl.textContent = '';
        const hint = document.createElement('div');
        hint.className = 'mingu-ai-empty text-center text-muted small py-4';
        hint.textContent = 'Chào bạn! Hãy hỏi mình về ví, hóa đơn, thủ tục, sự kiện, thư viện, ký túc xá, đơn hàng hoặc hướng dẫn sử dụng Mingu.';
        messagesEl.appendChild(hint);
    };

    const appendBubble = (role, text, links = [], isError = false) => {
        const empty = messagesEl.querySelector('.mingu-ai-empty');
        if (empty) empty.remove();

        const wrap = document.createElement('div');
        wrap.className = 'mingu-ai-bubble ' + (role === 'user' ? 'mingu-ai-user' : (isError ? 'mingu-ai-error' : 'mingu-ai-model'));

        const body = document.createElement('div');
        body.style.whiteSpace = 'pre-wrap';
        body.textContent = text;
        wrap.appendChild(body);

        if (Array.isArray(links) && links.length > 0) {
            const linkBox = document.createElement('div');
            linkBox.className = 'd-flex flex-wrap gap-1 mt-2';
            links.forEach((lk) => {
                if (!lk || typeof lk.url !== 'string' || !lk.url.startsWith('/')) return;
                const a = document.createElement('a');
                a.href = lk.url;
                a.className = 'btn btn-sm mingu-btn-outline rounded-pill py-0 px-2 small';
                a.textContent = lk.label || lk.url;
                linkBox.appendChild(a);
            });
            wrap.appendChild(linkBox);
        }

        messagesEl.appendChild(wrap);
        messagesEl.scrollTop = messagesEl.scrollHeight;
        return wrap;
    };

    const resetServerContext = () => {
        fetch('/api/ai/reset', {
            method: 'POST',
            headers: {
                'X-CSRF-Token': csrfToken,
                'Content-Type': 'application/json',
            },
        }).catch(() => {});
    };

    const openDrawer = () => {
        drawer.classList.add('open');
        drawer.setAttribute('aria-hidden', 'false');
        if (messagesEl.children.length === 0) showEmptyHint();
        input.focus();
    };

    const closeDrawer = () => {
        drawer.classList.remove('open');
        drawer.setAttribute('aria-hidden', 'true');
        // Reset conversation context on close so reopening starts fresh
        resetServerContext();
        showEmptyHint();
    };

    toggle?.addEventListener('click', openDrawer);
    closeBtn?.addEventListener('click', closeDrawer);
    resetBtn?.addEventListener('click', () => {
        resetServerContext();
        showEmptyHint();
    });

    form.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const message = input.value.trim();
        if (!message) return;

        input.value = '';
        input.disabled = true;
        sendBtn.disabled = true;
        appendBubble('user', message);

        const typing = appendBubble('model', 'Mingu đang suy nghĩ...');
        try {
            const resp = await fetch('/api/ai/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify({ message }),
            });
            const data = await resp.json().catch(() => ({}));
            typing.remove();

            if (!resp.ok || !data.ok) {
                appendBubble('model', data.error || 'Trợ lý AI tạm thời không khả dụng.', [], true);
            } else {
                appendBubble('model', data.answer || '', data.links || []);
            }
        } catch {
            typing.remove();
            appendBubble('model', 'Không thể kết nối máy chủ. Vui lòng thử lại.', [], true);
        } finally {
            input.disabled = false;
            sendBtn.disabled = false;
            input.focus();
        }
    });

    showEmptyHint();
});
