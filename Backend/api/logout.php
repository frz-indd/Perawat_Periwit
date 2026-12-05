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

// Simpan waktu terakhir dilihat saat logout (mundur 95 detik agar langsung berstatus offline).
try {
    require_once __DIR__ . "/../database/koneksi.php";
    if (isset($conn) && $conn instanceof mysqli && !empty($_SESSION["id_user"])) {
        date_default_timezone_set("Asia/Jakarta");
        $presenceKey = hash("sha256", session_id());
        $userId = (int) $_SESSION["id_user"];
        $lastSeenLogout = date("Y-m-d H:i:s", time() - 95);
        $updatePresence = $conn->prepare("INSERT INTO `user_presence` (`session_key`,`user_id`,`last_seen`) VALUES (?,?,?) ON DUPLICATE KEY UPDATE `user_id`=VALUES(`user_id`), `last_seen`=VALUES(`last_seen`)");
        if ($updatePresence) { $updatePresence->bind_param("sis", $presenceKey, $userId, $lastSeenLogout); $updatePresence->execute(); $updatePresence->close(); }
    }
} catch (Throwable $presenceError) { error_log("Logout presence update: " . $presenceError->getMessage()); }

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