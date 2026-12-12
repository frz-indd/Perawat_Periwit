<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/navbar-profile-session.php';

$userId = filter_var($_SESSION['id_user'] ?? null, FILTER_VALIDATE_INT);
$role = (string) ($_SESSION['role'] ?? 'user');
if ($userId === false || $userId < 1 || !in_array($role, ['', 'user', '0'], true)) {
    header('Location: ../auth/Login.php');
    exit;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$frontEndPosition = strpos($scriptPath, '/FrontEnd/');
$appBasePath = $frontEndPosition !== false ? substr($scriptPath, 0, $frontEndPosition) : '';
$config = [
    'apiUrl' => $appBasePath . '/Backend/api/chat.php',
    'csrfToken' => (string) $_SESSION['csrf'],
    'loginUrl' => '../auth/Login.php'
];
$userName = trim((string) ($_SESSION['nama_user'] ?? ''));
if ($userName === '') {
    $userName = 'Pengguna';
}
function chatPageEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chat Admin | Explore Majaku</title>
    <link rel="stylesheet" href="../CSS/chat.css?v=1">
</head>
<body class="chat-page">
    <main class="chat-shell">
        <header class="chat-topbar">
            <a class="chat-back" href="profil.php" aria-label="Kembali ke profil">&larr;</a>
            <div class="chat-brand-mark" aria-hidden="true">EM</div>
            <div class="chat-topbar-copy">
                <strong>Explore Majaku</strong>
                <span>Chat dengan admin</span>
            </div>
            <a class="chat-home-link" href="../../index.php">Beranda</a>
        </header>

        <section class="chat-card" aria-label="Percakapan dengan admin">
            <header class="chat-conversation-head">
                <div class="chat-avatar" aria-hidden="true">A</div>
                <div>
                    <h1>Admin Explore Majaku</h1>
                    <p><span class="chat-online-dot"></span>Biasanya membalas secepatnya</p>
                </div>
            </header>
            <div class="chat-notice" id="chatNotice" role="status" aria-live="polite"></div>
            <div class="chat-messages" id="chatMessages" role="log" aria-live="polite" aria-relevant="additions text">
                <p class="chat-loading">Memuat percakapan...</p>
            </div>
            <form class="chat-compose" id="chatForm">
                <label class="visually-hidden" for="chatInput">Tulis pesan</label>
                <textarea id="chatInput" name="message" rows="1" maxlength="2000" placeholder="Tulis pesan..." required></textarea>
                <button id="chatSend" type="submit" aria-label="Kirim pesan"><span>Kirim</span><span aria-hidden="true">&rarr;</span></button>
                <small>Masuk sebagai <?= chatPageEscape($userName) ?></small>
            </form>
        </section>
        <p class="chat-footnote">Percakapan ini hanya dapat dilihat oleh Anda dan admin.</p>
    </main>
    <script>window.userChatConfig = <?= json_encode($config, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
    <script src="../Js/chat.js?v=1" defer></script>
</body>
</html>
