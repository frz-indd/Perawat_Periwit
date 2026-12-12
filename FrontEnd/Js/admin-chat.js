(() => {
    'use strict';

    const config = window.adminChatConfig;
    const token = window.localStorage.getItem('admin_token') || window.sessionStorage.getItem('admin_token') || '';
    const threadList = document.getElementById('chatThreads');
    const threadCount = document.getElementById('chatThreadCount');
    const search = document.getElementById('chatSearch');
    const head = document.getElementById('conversationHead');
    const messages = document.getElementById('adminChatMessages');
    const notice = document.getElementById('adminChatNotice');
    const form = document.getElementById('adminChatForm');
    const input = document.getElementById('adminChatInput');
    const sendButton = document.getElementById('adminChatSend');
    let threads = [];
    let selectedUserId = null;
    let lastMessageId = 0;
    let polling = false;
    let threadRequest = 0;
    let knownIds = new Set();

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[char]);
    }

    function displayTime(value) {
        const date = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(date.getTime())) return '';
        return new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' }).format(date);
    }

    function showNotice(message) {
        notice.textContent = message;
        notice.classList.add('is-visible');
    }

    async function request(url, options = {}) {
        const response = await fetch(url, {
            cache: 'no-store',
            ...options,
            headers: {
                Accept: 'application/json',
                Authorization: `Bearer ${token}`,
                ...(options.body ? { 'Content-Type': 'application/json' } : {}),
                ...(options.headers || {})
            }
        });
        const result = await response.json().catch(() => {
            throw new Error('Respons server tidak dapat dibaca.');
        });
        if (response.status === 401 || response.status === 403) {
            window.localStorage.removeItem('admin_token');
            window.sessionStorage.removeItem('admin_token');
            window.location.replace(config.loginUrl);
            throw new Error('Sesi admin berakhir.');
        }
        if (!response.ok) throw new Error(result.message || 'Chat gagal diproses.');
        return result;
    }

    function renderThreads() {
        const query = search.value.trim().toLocaleLowerCase('id');
        const filtered = threads.filter(thread =>
            `${thread.name || ''} ${thread.email || ''} ${thread.user_id}`.toLocaleLowerCase('id').includes(query)
        );
        threadCount.textContent = String(threads.length);
        if (filtered.length === 0) {
            threadList.innerHTML = `<p class="admin-chat-state">${threads.length ? 'Pengguna tidak ditemukan.' : 'Belum ada pesan masuk.'}</p>`;
            return;
        }
        threadList.innerHTML = filtered.map(thread => {
            const name = thread.name || `Pengguna #${thread.user_id}`;
            const preview = `${thread.last_sender === 'admin' ? 'Anda: ' : ''}${thread.last_message || ''}`;
            return `<button type="button" class="admin-chat-thread${Number(thread.user_id) === selectedUserId ? ' is-active' : ''}" data-user-id="${Number(thread.user_id)}">
                <span class="admin-chat-thread-avatar">${escapeHtml(name.trim().charAt(0).toUpperCase() || 'U')}</span>
                <span class="admin-chat-thread-main">
                    <span class="admin-chat-thread-name">${escapeHtml(name)}</span>
                    <span class="admin-chat-thread-email">${escapeHtml(thread.email || `ID pengguna ${thread.user_id}`)}</span>
                    <span class="admin-chat-thread-preview">${escapeHtml(preview)}</span>
                </span>
                <span class="admin-chat-thread-meta">
                    <time class="admin-chat-thread-time">${escapeHtml(displayTime(thread.last_message_at))}</time>
                    ${thread.unread_count > 0 ? `<span class="admin-chat-unread">${Number(thread.unread_count) > 99 ? '99+' : Number(thread.unread_count)}</span>` : ''}
                </span>
            </button>`;
        }).join('');
    }

    function showEmptyConversation(title, description) {
        head.innerHTML = `<div class="admin-chat-empty-avatar"><i class="bi bi-chat-dots"></i></div><div><h2>${escapeHtml(title)}</h2><p>${escapeHtml(description)}</p></div>`;
        messages.innerHTML = '<div class="admin-chat-empty"><i class="bi bi-chat-square-text"></i><strong>Belum ada percakapan dipilih</strong><span>Pilih room pengguna di panel sebelah kiri.</span></div>';
        input.disabled = true;
        sendButton.disabled = true;
    }

    function renderMessage(message) {
        const id = Number(message.id);
        if (knownIds.has(id)) return;
        knownIds.add(id);
        const wasNearBottom = messages.scrollHeight - messages.scrollTop - messages.clientHeight < 80;
        messages.querySelector('.admin-chat-empty')?.remove();
        const bubble = document.createElement('article');
        bubble.className = `admin-chat-bubble${message.sender === 'admin' ? ' is-own' : ''}`;
        const text = document.createElement('div');
        text.textContent = message.message;
        const time = document.createElement('time');
        time.dateTime = message.created_at;
        time.textContent = displayTime(message.created_at);
        bubble.append(text, time);
        messages.appendChild(bubble);
        if (wasNearBottom || messages.children.length === 1) messages.scrollTop = messages.scrollHeight;
    }

    async function loadMessages(userId, requestId) {
        const result = await request(`${config.apiUrl}?user_id=${encodeURIComponent(userId)}&after_id=${encodeURIComponent(lastMessageId)}`);
        if (requestId !== threadRequest || Number(userId) !== selectedUserId) return;
        if (lastMessageId === 0 && result.data.length === 0) {
            if (!messages.querySelector('.admin-chat-empty')) {
                const empty = document.createElement('div');
                empty.className = 'admin-chat-empty';
                empty.innerHTML = '<i class="bi bi-chat-square-text"></i><strong>Belum ada pesan</strong><span>Balas pengguna untuk memulai percakapan.</span>';
                messages.appendChild(empty);
            }
        } else {
            messages.querySelector('.admin-chat-empty')?.remove();
            result.data.forEach(renderMessage);
        }
        lastMessageId = Number(result.last_id || lastMessageId);
        const selected = threads.find(thread => Number(thread.user_id) === selectedUserId);
        if (selected) {
            selected.unread_count = 0;
            renderThreads();
        }
        notice.classList.remove('is-visible');
    }

    async function loadInbox() {
        const result = await request(config.apiUrl);
        threads = Array.isArray(result.data) ? result.data : [];
        renderThreads();
        if (selectedUserId !== null && !threads.some(thread => Number(thread.user_id) === selectedUserId)) {
            selectedUserId = null;
            showEmptyConversation('Pilih percakapan', 'Pesan dari pengguna akan muncul di sini.');
        }
        if (selectedUserId === null && threads.length > 0) {
            selectThread(threads[0].user_id, false);
        }
    }

    function selectThread(userId, shouldLoad = true) {
        selectedUserId = Number(userId);
        const selected = threads.find(thread => Number(thread.user_id) === selectedUserId);
        if (!selected) return;
        lastMessageId = 0;
        knownIds = new Set();
        messages.innerHTML = '';
        const name = selected.name || `Pengguna #${selected.user_id}`;
        head.innerHTML = `<div class="admin-chat-empty-avatar">${escapeHtml(name.trim().charAt(0).toUpperCase() || 'U')}</div><div><h2>${escapeHtml(name)}</h2><p>${escapeHtml(selected.email || `ID pengguna ${selected.user_id}`)}</p></div>`;
        input.disabled = false;
        input.placeholder = `Balas ${name}...`;
        sendButton.disabled = false;
        renderThreads();
        const requestId = ++threadRequest;
        if (shouldLoad) {
            loadMessages(selectedUserId, requestId).catch(error => showNotice(error.message || 'Pesan tidak dapat dimuat.'));
        }
    }

    async function poll() {
        if (polling || document.visibilityState === 'hidden' || !token) return;
        polling = true;
        try {
            await loadInbox();
            if (selectedUserId !== null) await loadMessages(selectedUserId, threadRequest);
            notice.classList.remove('is-visible');
        } catch (error) {
            showNotice(error.message || 'Chat tidak dapat dimuat. Periksa koneksi lalu coba lagi.');
        } finally {
            polling = false;
        }
    }

    threadList.addEventListener('click', event => {
        const button = event.target.closest('[data-user-id]');
        if (button) selectThread(button.dataset.userId);
    });
    search.addEventListener('input', renderThreads);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const message = input.value.trim();
        if (!message || selectedUserId === null || sendButton.disabled) return;
        sendButton.disabled = true;
        try {
            await request(config.apiUrl, {
                method: 'POST',
                body: JSON.stringify({ user_id: selectedUserId, message })
            });
            input.value = '';
            await poll();
            input.focus();
        } catch (error) {
            showNotice(error.message || 'Balasan gagal dikirim. Silakan coba lagi.');
        } finally {
            sendButton.disabled = selectedUserId === null;
        }
    });
    document.getElementById('chatLogout').addEventListener('click', async () => {
        try {
            await request(config.logoutUrl, { method: 'POST' });
        } catch (error) {
            console.error('Admin logout request failed:', error);
        } finally {
            window.localStorage.removeItem('admin_token');
            window.sessionStorage.removeItem('admin_token');
            window.location.replace(config.loginUrl);
        }
    });

    if (!token) {
        window.location.replace(config.loginUrl);
        return;
    }
    search.value = '';
    poll();
    window.setInterval(poll, 5000);
})();
