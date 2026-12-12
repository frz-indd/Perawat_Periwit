(() => {
    'use strict';

    const config = window.userChatConfig;
    const messages = document.getElementById('chatMessages');
    const notice = document.getElementById('chatNotice');
    const form = document.getElementById('chatForm');
    const input = document.getElementById('chatInput');
    const sendButton = document.getElementById('chatSend');
    const knownIds = new Set();
    let lastId = 0;
    let polling = false;

    function showNotice(message) {
        notice.textContent = message;
        notice.classList.add('is-visible');
    }

    function formatTime(value) {
        const date = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(date.getTime())) return '';
        return new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' }).format(date);
    }

    function addMessage(message) {
        const id = Number(message.id);
        if (knownIds.has(id)) return;
        knownIds.add(id);
        const wasNearBottom = messages.scrollHeight - messages.scrollTop - messages.clientHeight < 80;
        messages.querySelector('.chat-loading, .chat-empty-message')?.remove();

        const bubble = document.createElement('article');
        bubble.className = `chat-bubble${message.sender === 'user' ? ' is-own' : ''}`;
        const content = document.createElement('div');
        content.textContent = message.message;
        const time = document.createElement('time');
        time.dateTime = message.created_at;
        time.textContent = formatTime(message.created_at);
        bubble.append(content, time);
        messages.appendChild(bubble);
        lastId = Math.max(lastId, id);
        if (wasNearBottom || messages.children.length === 1) messages.scrollTop = messages.scrollHeight;
    }

    async function request(url, options = {}) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            cache: 'no-store',
            ...options,
            headers: {
                Accept: 'application/json',
                ...(options.body ? { 'Content-Type': 'application/json' } : {}),
                ...(options.headers || {})
            }
        });
        const result = await response.json().catch(() => {
            throw new Error('Respons server tidak dapat dibaca.');
        });
        if (response.status === 401) {
            window.location.replace(config.loginUrl);
            throw new Error('Sesi login berakhir.');
        }
        if (!response.ok) throw new Error(result.message || 'Chat gagal diproses.');
        return result;
    }

    async function poll() {
        if (polling || document.visibilityState === 'hidden') return;
        polling = true;
        try {
            const result = await request(`${config.apiUrl}?after_id=${encodeURIComponent(lastId)}`);
            if (lastId === 0 && result.data.length === 0 && !messages.querySelector('.chat-empty-message')) {
                messages.innerHTML = '';
                const empty = document.createElement('p');
                empty.className = 'chat-empty-message';
                empty.textContent = 'Belum ada pesan. Mulai percakapan dengan admin.';
                messages.appendChild(empty);
            }
            result.data.forEach(addMessage);
            notice.classList.remove('is-visible');
        } catch (error) {
            showNotice(error.message || 'Chat tidak dapat dimuat. Periksa koneksi lalu coba lagi.');
        } finally {
            polling = false;
        }
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const message = input.value.trim();
        if (!message || sendButton.disabled) return;
        sendButton.disabled = true;
        try {
            const result = await request(config.apiUrl, {
                method: 'POST',
                body: JSON.stringify({ message }),
                headers: { 'X-CSRF-Token': config.csrfToken }
            });
            addMessage(result.data);
            input.value = '';
            notice.classList.remove('is-visible');
            input.focus();
        } catch (error) {
            showNotice(error.message || 'Pesan gagal dikirim. Silakan coba lagi.');
        } finally {
            sendButton.disabled = false;
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') poll();
    });
    poll();
    window.setInterval(poll, 4000);
})();
