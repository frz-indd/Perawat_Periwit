<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function fotoNavbarUrl(string $fotoOverride = ''): string
{
    $foto = trim($fotoOverride);
    if ($foto === '') {
        $user = is_array($_SESSION['user'] ?? null) ? $_SESSION['user'] : [];
        foreach ([
            $_SESSION['foto_profil'] ?? '',
            $_SESSION['foto'] ?? '',
            $user['foto_profil'] ?? '',
        ] as $kandidat) {
            if (is_string($kandidat) && trim($kandidat) !== '') {
                $foto = trim($kandidat);
                break;
            }
        }
    }

    if ($foto === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $foto) === 1) {
        return $foto;
    }
    if (preg_match('#^(?:\.\./)+#', $foto) === 1) {
        return $foto;
    }

    $scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $appRoot = preg_replace('~/FrontEnd/pages/[^/]+$~', '', $scriptPath);
    if (!is_string($appRoot) || $appRoot === $scriptPath) {
        $appRoot = rtrim(str_replace('\\', '/', dirname($scriptPath)), '/');
    }

    return rtrim($appRoot, '/') . '/' . ltrim($foto, '/');
}

function fotoNavbarClass(string $fotoOverride = ''): string
{
    return fotoNavbarUrl($fotoOverride) !== '' ? ' ada-foto' : '';
}

function fotoNavbarMarkup(string $fotoOverride = ''): string
{
    $foto = fotoNavbarUrl($fotoOverride);
    if ($foto === '') {
        return '';
    }

    $src = htmlspecialchars($foto, ENT_QUOTES, 'UTF-8');
    return '<img class="ep-ikon__foto" src="' . $src . '" alt="" referrerpolicy="no-referrer" onerror="this.parentNode.classList.remove(\'ada-foto\');this.remove()">';
}


// Kirim heartbeat dari setiap halaman pengguna yang memuat navbar bersama.
// Script dikeluarkan setelah seluruh HTML agar tidak mengganggu doctype/layout.
$chatWidgetUserId = filter_var($_SESSION['id_user'] ?? null, FILTER_VALIDATE_INT);
$chatWidgetRole = (string) ($_SESSION['role'] ?? 'user');
if ($chatWidgetUserId !== false && $chatWidgetUserId > 0 && in_array($chatWidgetRole, ['', 'user', '0'], true)) {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    $chatWidgetCsrf = (string) $_SESSION['csrf'];
    $presenceScriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $presenceScriptBase = preg_replace('~/FrontEnd/pages/[^/]+$~', '', $presenceScriptPath);
    if (!is_string($presenceScriptBase) || $presenceScriptBase === $presenceScriptPath) $presenceScriptBase = rtrim(str_replace('\\', '/', dirname($presenceScriptPath)), '/');
    $presenceEndpoint = rtrim($presenceScriptBase, '/') . '/Backend/api/user_presence.php';
    $tutorialScript = rtrim($presenceScriptBase, '/') . '/FrontEnd/Js/app-tutorial.js?v=app-tour-2';
    $tutorialUserId = filter_var($_SESSION['id_user'], FILTER_VALIDATE_INT);
    if ($tutorialUserId === false || $tutorialUserId < 1) {
        $tutorialUserId = null;
    }
    register_shutdown_function(static function () use ($presenceEndpoint, $tutorialScript, $tutorialUserId, $chatWidgetCsrf): void {
        $endpointJson = json_encode($presenceEndpoint, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        echo "\n<script>\n(()=>{const endpoint=" . $endpointJson . ";let busy=false;const beat=()=>{if(busy||document.visibilityState==='prerender')return;busy=true;fetch(endpoint,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'X-Requested-With':'XMLHttpRequest'}}).catch(()=>{}).finally(()=>{busy=false;});};beat();const timer=setInterval(beat,30000);document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='visible')beat();});window.addEventListener('pagehide',()=>{clearInterval(timer);});})();\n</script>\n";
        $userIdJson = json_encode($tutorialUserId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        $tutorialScriptUrl = htmlspecialchars($tutorialScript, ENT_QUOTES, 'UTF-8');
        echo "<script>window.exploreMajakuTutorialConfig={userId:" . $userIdJson . "};</script>\n";
        echo "<script src=\"" . $tutorialScriptUrl . "\"></script>\n";
        $chatWidgetRole = 'user';
        require __DIR__ . '/../chat-widget.php';
    });
}
