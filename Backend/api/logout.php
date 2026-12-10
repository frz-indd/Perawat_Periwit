<?php
if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    header("Allow: POST");
    http_response_code(405);
    exit("Metode tidak diizinkan.");
}

session_start();

$submittedCsrf = $_POST["csrf"] ?? "";
$sessionCsrf = $_SESSION["csrf"] ?? "";
if (
    !is_string($submittedCsrf) ||
    !is_string($sessionCsrf) ||
    $sessionCsrf === "" ||
    !hash_equals($sessionCsrf, $submittedCsrf)
) {
    http_response_code(403);
    exit("Sesi tidak valid. Silakan coba lagi.");
}

// Hapus kehadiran perangkat/sesi ini. Sesi pada perangkat lain tetap online.
try {
    require_once __DIR__ . "/../database/koneksi.php";
    if (isset($conn) && $conn instanceof mysqli && !empty($_SESSION["id_user"])) {
        $presenceKey = hash("sha256", session_id());
        $deletePresence = $conn->prepare("DELETE FROM `user_presence` WHERE `session_key` = ?");
        if ($deletePresence) { $deletePresence->bind_param("s", $presenceKey); $deletePresence->execute(); $deletePresence->close(); }
    }
} catch (Throwable $presenceError) { error_log("Logout presence cleanup: " . $presenceError->getMessage()); }

$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $cookie = session_get_cookie_params();
    setcookie(session_name(), "", [
        "expires" => time() - 42000,
        "path" => $cookie["path"],
        "domain" => $cookie["domain"],
        "secure" => $cookie["secure"],
        "httponly" => $cookie["httponly"],
        "samesite" => $cookie["samesite"] ?? "Lax"
    ]);
}

session_destroy();

header("Location: ../../index.php", true, 303);
exit;