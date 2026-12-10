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
$budgetRange = $_POST["budget_range"] ?? "";
$favoriteActivity = $_POST["favorite_activity"] ?? "";
$tripDuration = $_POST["trip_duration"] ?? "";
if ($categoryId === false || $categoryId === null || $categoryId < 1) {
    respondUserPreference(422, [
        "status" => "error",
        "field" => "preferred_category_id",
        "message" => "Pilih jenis wisata yang kamu sukai."
    ]);
}

if (
    !is_string($travelPurpose) ||
    !in_array($travelPurpose, ["family", "friends", "self_healing"], true)
) {
    respondUserPreference(422, [
        "status" => "error",
        "field" => "travel_purpose",
        "message" => "Pilih tujuan perjalananmu."
    ]);
}

$budgetRanges = ["under_25000", "25000_50000", "50000_100000", "above_100000"];
if (!is_string($budgetRange) || !in_array($budgetRange, $budgetRanges, true)) {
    respondUserPreference(422, [
        "status" => "error",
        "field" => "budget_range",
        "message" => "Pilih kisaran bujet tiketmu."
    ]);
}

$favoriteActivities = ["scenery", "water", "culinary", "culture", "adventure"];
if (!is_string($favoriteActivity) || !in_array($favoriteActivity, $favoriteActivities, true)) {
    respondUserPreference(422, [
        "status" => "error",
        "field" => "favorite_activity",
        "message" => "Pilih aktivitas favoritmu."
    ]);
}

$tripDurations = ["half_day", "full_day", "overnight"];
if (!is_string($tripDuration) || !in_array($tripDuration, $tripDurations, true)) {
    respondUserPreference(422, [
        "status" => "error",
        "field" => "trip_duration",
        "message" => "Pilih durasi wisatamu."
    ]);
}

$transactionStarted = false;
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

    $conn->begin_transaction();
    $transactionStarted = true;

    $onboardingStatement = $conn->prepare(
        "UPDATE user_onboarding
         SET budget_range = ?, favorite_activity = ?, trip_duration = ?, completed = 1
         WHERE Id_user = ? AND completed = 0"
    );
    $onboardingStatement->bind_param(
        "sssi",
        $budgetRange,
        $favoriteActivity,
        $tripDuration,
        $userId
    );
    $onboardingStatement->execute();
    $onboardingCompleted = $onboardingStatement->affected_rows === 1;
    $onboardingStatement->close();
    if (!$onboardingCompleted) {
        $conn->rollback();
        $transactionStarted = false;
        respondUserPreference(409, [
            "status" => "error",
            "message" => "Pertanyaan preferensi sudah pernah diselesaikan."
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
    $conn->commit();
    $transactionStarted = false;

    echo json_encode([
        "status" => "success",
        "data" => [
            "preferred_category_id" => (int) $categoryId,
            "travel_purpose" => $travelPurpose,
            "budget_range" => $budgetRange,
            "favorite_activity" => $favoriteActivity,
            "trip_duration" => $tripDuration
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $exception) {
    if ($transactionStarted && isset($conn) && $conn instanceof mysqli) {
        $conn->rollback();
    }
    error_log("Save user preference error: " . $exception->getMessage());
    respondUserPreference(500, [
        "status" => "error",
        "message" => "Preferensi belum berhasil disimpan. Silakan coba lagi."
    ]);
}
