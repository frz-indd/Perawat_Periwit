<?php

header("Content-Type: application/json; charset=utf-8");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once __DIR__ . "/google_oauth_helpers.php";

function respondUserPreference(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    header("Allow: POST");
    respondUserPreference(405, [
        "status" => "error",
        "message" => "Metode tidak diizinkan."
    ]);
}

googleOauthStartSession();

$userId = filter_var($_SESSION["id_user"] ?? null, FILTER_VALIDATE_INT);
if ($userId === false || $userId === null || $userId < 1) {
    respondUserPreference(401, [
        "status" => "error",
        "message" => "Sesi login tidak valid. Silakan masuk kembali."
    ]);
}

$providedToken = $_POST["csrf_token"] ?? "";
$expectedToken = $_SESSION["csrf_token"] ?? "";
if (
    !is_string($providedToken) || !is_string($expectedToken) ||
    $providedToken === "" || !hash_equals($expectedToken, $providedToken)
) {
    respondUserPreference(403, [
        "status" => "error",
        "message" => "Sesi formulir tidak valid. Muat ulang halaman dan coba lagi."
    ]);
}

$categoryId = filter_var($_POST["preferred_category_id"] ?? null, FILTER_VALIDATE_INT);
$travelPurpose = $_POST["travel_purpose"] ?? "";
if ($categoryId === false || $categoryId === null || $categoryId < 1) {
    respondUserPreference(422, [
        "status" => "error",
        "field" => "preferred_category_id",
        "message" => "Pilih jenis wisata yang kamu sukai."
    ]);
}

if (!is_string($travelPurpose) || !in_array($travelPurpose, ["family", "friends", "self_healing"], true)) {
    respondUserPreference(422, [
        "status" => "error",
        "field" => "travel_purpose",
        "message" => "Pilih tujuan perjalananmu."
    ]);
}

try {
    require_once __DIR__ . "/../database/koneksi.php";
    if (!$conn instanceof mysqli) {
        throw new RuntimeException("Koneksi database tidak tersedia.");
    }

    $category = $conn->prepare(
        "SELECT Id_kategori FROM kategori WHERE Id_kategori = ? AND aktif = 1 LIMIT 1"
    );
    $category->bind_param("i", $categoryId);
    $category->execute();
    $category->store_result();
    $categoryIsActive = $category->num_rows === 1;
    $category->close();

    if (!$categoryIsActive) {
        respondUserPreference(422, [
            "status" => "error",
            "field" => "preferred_category_id",
            "message" => "Jenis wisata yang dipilih sudah tidak tersedia."
        ]);
    }

    $statement = $conn->prepare(
        "INSERT INTO user_preference (Id_user, preferred_category_id, travel_purpose)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE
            preferred_category_id = VALUES(preferred_category_id),
            travel_purpose = VALUES(travel_purpose)"
    );
    $statement->bind_param("iis", $userId, $categoryId, $travelPurpose);
    $statement->execute();
    $statement->close();
    unset($_SESSION["show_preference_modal"]);

    echo json_encode([
        "status" => "success",
        "data" => [
            "preferred_category_id" => (int) $categoryId,
            "travel_purpose" => $travelPurpose
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $exception) {
    error_log("Save user preference error: " . $exception->getMessage());
    respondUserPreference(500, [
        "status" => "error",
        "message" => "Preferensi belum berhasil disimpan. Silakan coba lagi."
    ]);
}
