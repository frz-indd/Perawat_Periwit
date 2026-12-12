<?php
if (!isset($chatWidgetRole) || !in_array($chatWidgetRole, ['user', 'admin'], true)) {
    return;
}

$widgetScriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$widgetFrontEndPosition = strpos($widgetScriptPath, '/FrontEnd/');
$widgetBasePath = $widgetFrontEndPosition !== false ? substr($widgetScriptPath, 0, $widgetFrontEndPosition) : '';
$widgetConfig = [
    'role' => $chatWidgetRole,
    'apiUrl' => $widgetBasePath . '/Backend/api/' . ($chatWidgetRole === 'admin' ? 'admin_chat.php' : 'chat.php'),
    'csrfToken' => $chatWidgetRole === 'user' ? (string) ($chatWidgetCsrf ?? '') : '',
    'loginUrl' => $widgetBasePath . '/FrontEnd/auth/' . ($chatWidgetRole === 'admin' ? 'login-admin.php' : 'Login.php'),
    'fullChatUrl' => $widgetBasePath . '/FrontEnd/' . ($chatWidgetRole === 'admin' ? 'admin/admin-chat.php' : 'pages/chat.php')
];
$widgetConfigJson = json_encode($widgetConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$widgetCssUrl = htmlspecialchars($widgetBasePath . '/FrontEnd/CSS/chat-widget.css?v=1', ENT_QUOTES, 'UTF-8');
$widgetJsUrl = htmlspecialchars($widgetBasePath . '/FrontEnd/Js/chat-widget.js?v=1', ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="<?= $widgetCssUrl ?>">
<div class="chat-widget" id="chatWidget" data-role="<?= htmlspecialchars($chatWidgetRole, ENT_QUOTES, 'UTF-8') ?>" hidden>
    <button class="chat-widget-launcher" id="chatWidgetLauncher" type="button" aria-expanded="false" aria-controls="chatWidgetPanel" aria-label="Buka chat">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H6l-3 2v-5.5A7.5 7.5 0 1 1 20 11.5Z"/><path d="M8 11h8M8 14.5h5"/></svg>
        <span class="chat-widget-badge" id="chatWidgetBadge" hidden>0</span>
    </button>
    <section class="chat-widget-panel" id="chatWidgetPanel" aria-label="Chat" hidden>
        <header class="chat-widget-header">
            <div class="chat-widget-avatar" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H6l-3 2v-5.5A7.5 7.5 0 1 1 20 11.5Z"/><path d="M8 11h8M8 14.5h5"/></svg></div>
            <div class="chat-widget-header-copy">
                <strong id="chatWidgetTitle"><?= $chatWidgetRole === 'admin' ? 'Chat pengguna' : 'Chat dengan admin' ?></strong>
                <span id="chatWidgetSubtitle"><?= $chatWidgetRole === 'admin' ? 'Pilih room untuk membalas' : 'Kami siap membantu Anda' ?></span>
            </div>
            <?php if ($chatWidgetRole === 'admin'): ?>
                <label class="chat-widget-room-wrap">
                    <span class="visually-hidden">Pilih room chat</span>
                    <select id="chatWidgetRoom" aria-label="Pilih room chat">
                        <option value="">Memuat room...</option>
                    </select>
                </label>
            <?php endif; ?>
            <button class="chat-widget-close" id="chatWidgetClose" type="button" aria-label="Tutup chat">&times;</button>
        </header>
        <div class="chat-widget-alert" id="chatWidgetAlert" role="status" aria-live="polite"></div>
        <div class="chat-widget-messages" id="chatWidgetMessages" role="log" aria-live="polite" aria-relevant="additions text">
            <p class="chat-widget-empty">Memuat percakapan...</p>
        </div>
        <form class="chat-widget-compose" id="chatWidgetForm">
            <label class="visually-hidden" for="chatWidgetInput">Tulis pesan</label>
            <textarea id="chatWidgetInput" rows="1" maxlength="2000" placeholder="Tulis pesan..." required></textarea>
            <button id="chatWidgetSend" type="submit" aria-label="Kirim pesan"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 11 18-8-7 18-3-7-8-3Z"/><path d="m11 14 5-5"/></svg></button>
        </form>
        <a class="chat-widget-full-link" id="chatWidgetFullLink" href="<?= htmlspecialchars($widgetConfig['fullChatUrl'], ENT_QUOTES, 'UTF-8') ?>">
            <?= $chatWidgetRole === 'admin' ? 'Buka halaman semua chat' : 'Buka halaman chat' ?> <span aria-hidden="true">&rarr;</span>
        </a>
    </section>
</div>
<script>window.chatWidgetConfig = <?= $widgetConfigJson ?>;</script>
<script src="<?= $widgetJsUrl ?>" defer></script>
