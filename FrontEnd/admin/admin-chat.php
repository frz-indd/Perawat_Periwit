<?php
declare(strict_types=1);
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$frontEndPosition = strpos($scriptPath, '/FrontEnd/');
$appBasePath = $frontEndPosition !== false ? substr($scriptPath, 0, $frontEndPosition) : '';
$config = [
    'apiUrl' => $appBasePath . '/Backend/api/admin_chat.php',
    'logoutUrl' => $appBasePath . '/api/admin/logout',
    'loginUrl' => '../auth/login-admin.php'
];
function adminChatEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chat Pengguna | Explore Majaku Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../CSS/admin-data-wisata.css?v=20261201-v22-ticket-table-width" rel="stylesheet">
    <link href="../CSS/admin-dashboard.css?v=20261123-profile-active-label" rel="stylesheet">
    <link href="../CSS/admin-chat.css?v=1" rel="stylesheet">
</head>
<body class="admin-chat-page">
    <header class="admin-chat-topbar">
        <a href="admin-dashboard.php" class="admin-chat-brand">Explore Majaku <span>Admin</span></a>
        <div class="admin-chat-topbar-actions">
            <a href="admin-dashboard.php"><i class="bi bi-arrow-left"></i> Dashboard</a>
            <button type="button" id="chatLogout"><i class="bi bi-box-arrow-right"></i> Keluar</button>
        </div>
    </header>
    <main class="admin-chat-main">
        <div class="admin-chat-heading">
            <div>
                <p class="admin-chat-eyebrow">LAYANAN PENGGUNA</p>
                <h1>Chat pengguna</h1>
                <p>Percakapan setiap pengguna tersimpan di room masing-masing.</p>
            </div>
            <span class="admin-chat-live"><i></i> Sinkron otomatis</span>
        </div>
        <section class="admin-chat-workspace" aria-label="Daftar dan percakapan chat">
            <aside class="admin-chat-inbox">
                <div class="admin-chat-inbox-head">
                    <h2>Pesan masuk</h2>
                    <span id="chatThreadCount">0</span>
                </div>
                <label class="admin-chat-search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <span class="visually-hidden">Cari pengguna</span>
                    <input type="search" id="chatSearch" placeholder="Cari nama atau email">
                </label>
                <div class="admin-chat-thread-list" id="chatThreads" aria-live="polite">
                    <p class="admin-chat-state">Memuat pesan...</p>
                </div>
            </aside>
            <section class="admin-chat-conversation" aria-label="Pesan pengguna terpilih">
                <header class="admin-chat-conversation-head" id="conversationHead">
                    <div class="admin-chat-empty-avatar"><i class="bi bi-chat-dots"></i></div>
                    <div><h2>Pilih percakapan</h2><p>Pesan dari pengguna akan muncul di sini.</p></div>
                </header>
                <div class="admin-chat-alert" id="adminChatNotice" role="status" aria-live="polite"></div>
                <div class="admin-chat-messages" id="adminChatMessages" role="log" aria-live="polite" aria-relevant="additions text">
                    <div class="admin-chat-empty"><i class="bi bi-chat-square-text"></i><strong>Belum ada percakapan dipilih</strong><span>Pilih room pengguna di panel sebelah kiri.</span></div>
                </div>
                <form class="admin-chat-compose" id="adminChatForm">
                    <label class="visually-hidden" for="adminChatInput">Tulis balasan</label>
                    <textarea id="adminChatInput" rows="1" maxlength="2000" placeholder="Pilih percakapan untuk membalas..." disabled required></textarea>
                    <button id="adminChatSend" type="submit" disabled aria-label="Kirim balasan"><i class="bi bi-send-fill"></i></button>
                </form>
            </section>
        </section>
    </main>
    <script>window.adminChatConfig = <?= json_encode($config, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
    <script src="../Js/admin-chat.js?v=1" defer></script>
    <?php $chatWidgetRole = 'admin'; require __DIR__ . '/../chat-widget.php'; ?>
</body>
</html>
