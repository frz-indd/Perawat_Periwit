(() => {
    'use strict';

    const config = window.chatWidgetConfig;
    const root = document.getElementById('chatWidget');
    const launcher = document.getElementById('chatWidgetLauncher');
    const panel = document.getElementById('chatWidgetPanel');
    const closeButton = document.getElementById('chatWidgetClose');
    const messages = document.getElementById('chatWidgetMessages');
    const alertBox = document.getElementById('chatWidgetAlert');
    const form = document.getElementById('chatWidgetForm');
    const input = document.getElementById('chatWidgetInput');
    const sendButton = document.getElementById('chatWidgetSend');
    const badge = document.getElementById('chatWidgetBadge');
    const roomSelect = document.getElementById('chatWidgetRoom');
    const title = document.getElementById('chatWidgetTitle');
    const subtitle = document.getElementById('chatWidgetSubtitle');
    const fullLink = document.getElementById('chatWidgetFullLink');
    const adminMode = config?.role === 'admin';
    const token = adminMode ? getAdminToken() : '';
    let activeUserId = null;
    let lastId = 0;
    let threads = [];
    let messageIds = new Set();
    let polling = false;

    function getAdminToken() {
        try {
            return window.localStorage.getItem('admin_token') || window.sessionStorage.getItem('admin_token') || '';
        } catch (error) {
            console.error('Unable to read admin session token:', error);
            return '';
        }
    }

    function showAlert(message) {
        alertBox.textContent = message;
        alertBox.classList.add('is-visible');
    }

    function formatTime(value) {
        const date = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(date.getTime())) return '';
        return new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' }).format(date);
    }

    function setEmpty(message) {
        messages.replaceChildren();
        const empty = document.createElement('p');
        empty.className = 'chat-widget-empty';
        empty.textContent = message;
        messages.appendChild(empty);
    }

    function appendMessage(message) {
        const id = Number(message.id);
        if (messageIds.has(id)) return;
        messageIds.add(id);
        const wasNearBottom = messages.scrollHeight - messages.scrollTop - messages.clientHeight < 60;
        messages.querySelector('.chat-widget-empty')?.remove();

        const bubble = document.createElement('article');
        bubble.className = `chat-widget-message${message.sender === (adminMode ? 'admin' : 'user') ? ' is-own' : ''}`;
        const text = document.createElement('div');
        text.textContent = message.message;
        const time = document.createElement('time');
        time.dateTime = message.created_at;
        time.textContent = formatTime(message.created_at);
        bubble.append(text, time);
        messages.appendChild(bubble);
        lastId = Math.max(lastId, id);
        if (wasNearBottom || messages.children.length === 1) messages.scrollTop = messages.scrollHeight;
    }

    function setBadge(count) {
        const unread = Math.max(0, Number(count) || 0);
        badge.hidden = unread === 0;
        badge.textContent = unread > 99 ? '99+' : String(unread);
        launcher.setAttribute('aria-label', unread > 0 ? `Buka chat, ${unread} pesan belum dibaca` : 'Buka chat');
    }

    function requestHeaders(body) {
        return {
            Accept: 'application/json',
            ...(body ? { 'Content-Type': 'application/json' } : {}),
            ...(adminMode ? { Authorization: `Bearer ${token}` } : {})
        };
    }

    async function request(url, options = {}) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            cache: 'no-store',
            ...options,
            headers: {
                ...requestHeaders(options.body),
                ...(options.headers || {})
            }
        });
        const result = await response.json().catch(() => {
            throw new Error('Respons server tidak dapat dibaca.');
        });
        if (adminMode && (response.status === 401 || response.status === 403)) {
            try {
                window.localStorage.removeItem('admin_token');
                window.sessionStorage.removeItem('admin_token');
            } catch (error) {
                console.error('Unable to clear admin session token:', error);
            }
            window.location.replace(config.loginUrl);
            throw new Error('Sesi admin berakhir.');
        }
        if (!adminMode && response.status === 401) {
            window.location.replace(config.loginUrl);
            throw new Error('Sesi login berakhir.');
        }
        if (!response.ok) throw new Error(result.message || 'Chat gagal diproses.');
        return result;
    }

    function updateRoomOptions() {
        const previousId = activeUserId;
        const rememberedId = getRememberedRoom();
        const preferred = previousId ?? rememberedId;
        const selected = threads.find(thread => Number(thread.user_id) === Number(preferred)) || threads[0] || null;
        const options = [new Option(threads.length ? 'Pilih room...' : 'Belum ada chat masuk', '')];
        threads.forEach(thread => {
            const name = thread.name || `Pengguna #${thread.user_id}`;
            const unread = Number(thread.unread_count) || 0;
            options.push(new Option(`${name}${unread > 0 ? ` (${unread})` : ''}`, String(thread.user_id)));
        });
        roomSelect.replaceChildren(...options);
        const nextId = selected ? Number(selected.user_id) : null;
        roomSelect.value = nextId === null ? '' : String(nextId);
        if (nextId !== previousId) {
            activeUserId = nextId;
            lastId = 0;
            messageIds = new Set();
            setEmpty(nextId === null ? 'Belum ada pesan masuk dari pengguna.' : 'Buka chat untuk memuat percakapan.');
            updateAdminHeader(selected);
            rememberRoom(nextId);
        } else if (selected) {
            updateAdminHeader(selected);
        } else {
            updateAdminHeader(null);
            setEmpty('Belum ada pesan masuk dari pengguna.');
        }
        input.disabled = activeUserId === null;
        sendButton.disabled = activeUserId === null;
        setBadge(threads.reduce((total, thread) => total + (Number(thread.unread_count) || 0), 0));
    }

    function updateAdminHeader(thread) {
        if (!thread) {
            title.textContent = 'Chat pengguna';
            subtitle.textContent = 'Pilih room untuk membalas';
            return;
        }
        title.textContent = thread.name || `Pengguna #${thread.user_id}`;
        subtitle.textContent = thread.email || `ID pengguna ${thread.user_id}`;
        input.placeholder = `Balas ${thread.name || 'pengguna'}...`;
    }

    function getRememberedRoom() {
        try {
            const id = Number(window.sessionStorage.getItem('admin_chat_widget_user_id'));
            return Number.isInteger(id) && id > 0 ? id : null;
        } catch (error) {
            console.error('Unable to read selected chat room:', error);
            return null;
        }
    }

    function rememberRoom(id) {
        try {
            if (id === null) window.sessionStorage.removeItem('admin_chat_widget_user_id');
            else window.sessionStorage.setItem('admin_chat_widget_user_id', String(id));
        } catch (error) {
            console.error('Unable to save selected chat room:', error);
        }
    }

    async function loadMessages() {
        const url = adminMode
            ? `${config.apiUrl}?user_id=${encodeURIComponent(activeUserId)}&after_id=${encodeURIComponent(lastId)}`
            : `${config.apiUrl}?after_id=${encodeURIComponent(lastId)}`;
        const result = await request(url);
        if (adminMode && activeUserId === null) return;
        if (lastId === 0 && result.data.length === 0) {
            setEmpty(adminMode ? 'Belum ada pesan di room ini.' : 'Belum ada pesan. Mulai percakapan dengan admin.');
        } else {
            result.data.forEach(appendMessage);
        }
        if (adminMode) {
            const selected = threads.find(thread => Number(thread.user_id) === activeUserId);
            if (selected) selected.unread_count = 0;
            setBadge(threads.reduce((total, thread) => total + (Number(thread.unread_count) || 0), 0));
            const option = [...roomSelect.options].find(item => Number(item.value) === activeUserId);
            if (option) option.textContent = selected?.name || `Pengguna #${activeUserId}`;
        }
    }

    async function poll() {
        if (polling || document.visibilityState === 'hidden') return;
        if (!adminMode && panel.hidden) return;
        polling = true;
        try {
            if (adminMode) {
                const result = await request(config.apiUrl);
                threads = Array.isArray(result.data) ? result.data : [];
                updateRoomOptions();
                if (!panel.hidden && activeUserId !== null) await loadMessages();
            } else {
                await loadMessages();
            }
            alertBox.classList.remove('is-visible');
        } catch (error) {
            showAlert(error.message || 'Chat tidak dapat dimuat. Periksa koneksi lalu coba lagi.');
        } finally {
            polling = false;
        }
    }

    function selectRoom(userId) {
        activeUserId = userId ? Number(userId) : null;
        lastId = 0;
        messageIds = new Set();
        rememberRoom(activeUserId);
        const thread = threads.find(item => Number(item.user_id) === activeUserId);
        updateAdminHeader(thread || null);
        setEmpty(activeUserId === null ? 'Pilih room untuk melihat percakapan.' : 'Memuat percakapan...');
        input.disabled = activeUserId === null;
        sendButton.disabled = activeUserId === null;
        poll();
    }

    function openPanel(open) {
        panel.hidden = !open;
        launcher.setAttribute('aria-expanded', String(open));
        if (open) {
            poll();
            if (!input.disabled) input.focus();
        }
    }

    launcher.addEventListener('click', () => openPanel(panel.hidden));
    closeButton.addEventListener('click', () => openPanel(false));
    roomSelect?.addEventListener('change', () => selectRoom(roomSelect.value));
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const message = input.value.trim();
        if (!message || sendButton.disabled) return;
        sendButton.disabled = true;
        try {
            const payload = adminMode
                ? { user_id: activeUserId, message }
                : { message };
            const result = await request(config.apiUrl, {
                method: 'POST',
                body: JSON.stringify(payload),
                headers: adminMode ? {} : { 'X-CSRF-Token': config.csrfToken }
            });
            appendMessage(result.data);
            input.value = '';
            if (adminMode) {
                const thread = threads.find(item => Number(item.user_id) === activeUserId);
                if (thread) {
                    thread.last_message = message;
                    thread.last_sender = 'admin';
                    thread.unread_count = 0;
                }
                setBadge(threads.reduce((total, item) => total + (Number(item.unread_count) || 0), 0));
                updateAdminHeader(thread);
            }
            alertBox.classList.remove('is-visible');
            input.focus();
        } catch (error) {
            showAlert(error.message || 'Pesan gagal dikirim. Silakan coba lagi.');
        } finally {
            sendButton.disabled = adminMode && activeUserId === null;
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') poll();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !panel.hidden) openPanel(false);
    });

    if (!adminMode || token) {
        root.hidden = false;
        fullLink.href = config.fullChatUrl;
        poll();
        window.setInterval(poll, 5000);
    }
})();
