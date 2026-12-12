<?php
declare(strict_types=1);

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, private");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$respond = static function (int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "httponly" => true,
        "samesite" => "Lax"
    ]);
    session_start();
}

$userId = filter_var($_SESSION["id_user"] ?? null, FILTER_VALIDATE_INT);
$role = (string) ($_SESSION["role"] ?? "user");
if ($userId === false || $userId < 1 || !in_array($role, ["", "user", "0"], true)) {
    $respond(401, ["status" => "unauthenticated", "message" => "Silakan login sebagai pengguna untuk membuka chat."]);
}

$method = strtoupper((string) ($_SERVER["REQUEST_METHOD"] ?? ""));
if (!in_array($method, ["GET", "POST"], true)) {
    header("Allow: GET, POST");
    $respond(405, ["status" => "method_not_allowed", "message" => "Metode yang diizinkan: GET dan POST."]);
}

if ($method === "POST") {
    $csrfToken = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";
    $sessionToken = $_SESSION["csrf"] ?? "";
    if (!is_string($csrfToken) || !is_string($sessionToken) || $sessionToken === "" || !hash_equals($sessionToken, $csrfToken)) {
        $respond(403, ["status" => "csrf_invalid", "message" => "Token keamanan tidak valid. Muat ulang halaman lalu coba lagi."]);
    }

    $contentType = strtolower(trim(explode(";", (string) ($_SERVER["CONTENT_TYPE"] ?? ""))[0]));
    if ($contentType !== "application/json") {
        $respond(415, ["status" => "unsupported_media_type", "message" => "Gunakan Content-Type: application/json."]);
    }

    $input = json_decode((string) file_get_contents("php://input"), true);
    if (!is_array($input) || json_last_error() !== JSON_ERROR_NONE) {
        $respond(400, ["status" => "invalid_json", "message" => "Body harus berupa JSON yang valid."]);
    }
    $message = $input["message"] ?? null;
    if (!is_string($message)) {
        $respond(422, ["status" => "validation_error", "message" => "Pesan wajib berupa teks."]);
    }
    $message = trim($message);
    $length = function_exists("mb_strlen") ? mb_strlen($message, "UTF-8") : preg_match_all("/./us", $message);
    if ($message === "" || $length === false || $length > 2000) {
        $respond(422, ["status" => "validation_error", "message" => "Pesan wajib diisi dan maksimal 2000 karakter."]);
    }
}

try {
    require_once __DIR__ . "/../database/koneksi.php";
    require_once __DIR__ . "/../database/chat_messages_repository.php";
    if (!$conn instanceof mysqli) {
        throw new RuntimeException("Database connection is unavailable.");
    }
    ensureChatMessagesTable($conn);

    if ($method === "GET") {
        $afterId = filter_var($_GET["after_id"] ?? 0, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]);
        if ($afterId === false) {
            $respond(400, ["status" => "invalid_cursor", "message" => "ID pesan tidak valid."]);
        }

        if ($afterId === 0) {
            $stmt = $conn->prepare(
                "SELECT id, sender, message, created_at
                 FROM (
                     SELECT id, sender, message, created_at
                     FROM chat_messages
                     WHERE user_id = ?
                     ORDER BY id DESC
                     LIMIT 100
                 ) recent_messages
                 ORDER BY id ASC"
            );
            $stmt->bind_param("i", $userId);
        } else {
            $stmt = $conn->prepare(
                "SELECT id, sender, message, created_at
                 FROM chat_messages
                 WHERE user_id = ? AND id > ?
                 ORDER BY id ASC
                 LIMIT 100"
            );
            $stmt->bind_param("ii", $userId, $afterId);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $messages = [];
        $lastId = $afterId;
        while ($row = $result->fetch_assoc()) {
            $row["id"] = (int) $row["id"];
            $lastId = max($lastId, $row["id"]);
            $messages[] = $row;
        }
        $stmt->close();

        if ($lastId > 0) {
            $read = $conn->prepare(
                "UPDATE chat_messages
                 SET read_at = NOW()
                 WHERE user_id = ? AND sender = 'admin' AND read_at IS NULL AND id <= ?"
            );
            $read->bind_param("ii", $userId, $lastId);
            $read->execute();
            $read->close();
        }

        $respond(200, ["status" => "success", "data" => $messages, "last_id" => $lastId]);
    }

    $stmt = $conn->prepare(
        "INSERT INTO chat_messages (user_id, sender, message)
         VALUES (?, 'user', ?)"
    );
    $stmt->bind_param("is", $userId, $message);
    $stmt->execute();
    $id = (int) $conn->insert_id;
    $stmt->close();

    $stmt = $conn->prepare(
        "SELECT id, sender, message, created_at
         FROM chat_messages
         WHERE id = ? AND user_id = ?
         LIMIT 1"
    );
    $stmt->bind_param("ii", $id, $userId);
    $stmt->execute();
    $sent = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$sent) {
        throw new RuntimeException("Sent chat message could not be loaded.");
    }
    $sent["id"] = (int) $sent["id"];

    $respond(201, ["status" => "success", "data" => $sent]);
} catch (mysqli_sql_exception $exception) {
    error_log("User chat database error: " . $exception->getMessage());
    if ((int) $exception->getCode() === 1146) {
        $respond(503, ["status" => "chat_not_installed", "message" => "Tabel chat belum tersedia. Jalankan Backend/database/chat_messages_migration.sql pada database hosting."]);
    }
    $respond(500, ["status" => "server_error", "message" => "Chat gagal dimuat. Silakan coba lagi."]);
} catch (Throwable $exception) {
    error_log("User chat error: " . $exception->getMessage());
    $respond(500, ["status" => "server_error", "message" => "Chat gagal diproses. Silakan coba lagi."]);
}
