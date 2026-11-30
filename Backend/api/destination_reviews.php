
<?php
header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/../middleware/moderasi-komentar.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$respond = static function (int $code, array $data): void {
    http_response_code($code);
    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
};

// Mulai session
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

// Hanya POST
if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    header("Allow: POST");

    $respond(405, [
        "status" => "method_not_allowed",
        "message" => "Metode yang diizinkan: POST."
    ]);
}

// Validasi pengguna
$userId = filter_var(
    $_SESSION["id_user"] ?? null,
    FILTER_VALIDATE_INT
);

$sessionRole = $_SESSION["role"] ?? "user";

$isUserRole = in_array(
    (string) $sessionRole,
    ["user", "0"],
    true
);

if ($userId === false || $userId < 1 || !$isUserRole) {
    $respond(401, [
        "status" => "unauthenticated",
        "message" => "Silakan login sebagai pengguna untuk mengirim ulasan."
    ]);
}

// Validasi CSRF
$csrfToken = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";
$sessionToken = $_SESSION["csrf"] ?? "";

if (
    !is_string($csrfToken) ||
    !is_string($sessionToken) ||
    $sessionToken === "" ||
    !hash_equals($sessionToken, $csrfToken)
) {
    $respond(403, [
        "status" => "csrf_invalid",
        "message" => "Token keamanan tidak valid. Muat ulang halaman lalu coba lagi."
    ]);
}

// Validasi Content-Type
$contentType = strtolower(
    trim(
        explode(
            ";",
            (string) ($_SERVER["CONTENT_TYPE"] ?? "")
        )[0]
    )
);

if ($contentType !== "application/json") {
    $respond(415, [
        "status" => "unsupported_media_type",
        "message" => "Gunakan Content-Type: application/json."
    ]);
}

// Baca JSON
$input = json_decode(
    (string) file_get_contents("php://input"),
    true
);

if (!is_array($input) || json_last_error() !== JSON_ERROR_NONE) {
    $respond(400, [
        "status" => "invalid_json",
        "message" => "Body harus berupa JSON yang valid."
    ]);
}

// Validasi rating
$rating = $input["rating"] ?? null;

if (
    !(
        is_int($rating) ||
        (
            is_string($rating) &&
            preg_match('/^[1-5]$/', $rating) === 1
        )
    ) ||
    (int) $rating < 1 ||
    (int) $rating > 5
) {
    $respond(422, [
        "status" => "validation_error",
        "message" => "Rating harus berupa bilangan bulat 1 sampai 5."
    ]);
}

$rating = (int) $rating;

// Validasi komentar
$reviewText = $input["text"] ?? $input["komentar"] ?? null;

if (!is_string($reviewText)) {
    $respond(422, [
        "status" => "validation_error",
        "message" => "Field text wajib berupa teks."
    ]);
}

$reviewText = trim($reviewText);

$textLength = function_exists("mb_strlen")
    ? mb_strlen($reviewText, "UTF-8")
    : strlen($reviewText);

if ($reviewText === "" || $textLength > 500) {
    $respond(422, [
        "status" => "validation_error",
        "message" => "Teks ulasan wajib diisi dan maksimal 500 karakter."
    ]);
}

// Moderasi komentar
$reviewText = sensorKomentar($reviewText);

// Validasi ID wisata
$destinationId = $_GET["id"] ?? "";

if (
    !is_string($destinationId) ||
    !preg_match('/^[A-Za-z0-9_-]{1,16}$/', $destinationId)
) {
    $respond(400, [
        "status" => "invalid_destination_id",
        "message" => "ID destinasi tidak valid."
    ]);
}

// Penanda proses untuk membantu menemukan sumber error
$stage = "memuat_koneksi_database";

try {
    require_once __DIR__ . "/../database/koneksi.php";

    if (!($conn instanceof mysqli)) {
        $respond(503, [
            "status" => "database_unavailable",
            "message" => "Koneksi database tidak tersedia."
        ]);
    }

    // Mulai transaksi
    $stage = "memulai_transaksi";
    $conn->begin_transaction();

    // Pastikan wisata tersedia
    $stage = "cek_destinasi";

    $destination = $conn->prepare(
        "SELECT id_wisata
         FROM wisata
         WHERE id_wisata = ?
         FOR UPDATE"
    );

    $destination->bind_param("s", $destinationId);
    $destination->execute();
    $destination->store_result();

    if ($destination->num_rows !== 1) {
        $destination->close();
        $conn->rollback();

        $respond(404, [
            "status" => "destination_not_found",
            "message" => "Destinasi tidak ditemukan."
        ]);
    }

    $destination->close();

    // Cari ulasan pengguna pada wisata yang sedang dibuka.
    // Ulasan untuk wisata lain tidak akan terpengaruh.
    $stage = "cek_ulasan_lama";

    $existingReview = $conn->prepare(
        "SELECT Id_ulasan
         FROM ulasan
         WHERE Id_user = ? AND Id_wisata = ?
         ORDER BY Id_ulasan DESC
         LIMIT 1
         FOR UPDATE"
    );

    $existingReview->bind_param(
        "is",
        $userId,
        $destinationId
    );

    $existingReview->execute();

    $existingReview->bind_result($existingReviewId);

    $hasExistingReview = $existingReview->fetch();

    $existingReview->close();

    if ($hasExistingReview) {

        // Jika sudah pernah mengulas wisata ini,
        // perbarui ulasan yang sama.
        $stage = "update_ulasan";

        $saveReview = $conn->prepare(
            "UPDATE ulasan
             SET rating = ?,
                 komentar = ?,
                 tanggal_ulasan = CURDATE()
             WHERE Id_ulasan = ?"
        );

        $reviewId = (int) $existingReviewId;

        $saveReview->bind_param(
            "isi",
            $rating,
            $reviewText,
            $reviewId
        );

        $saveReview->execute();
        $saveReview->close();

        $responseCode = 200;

    } else {

        // Jika belum pernah mengulas wisata ini,
        // buat ulasan baru.
        $stage = "insert_ulasan";

        $saveReview = $conn->prepare(
            "INSERT INTO ulasan
                (Id_user, Id_wisata, rating, komentar, tanggal_ulasan)
             VALUES (?, ?, ?, ?, CURDATE())"
        );

        $saveReview->bind_param(
            "isis",
            $userId,
            $destinationId,
            $rating,
            $reviewText
        );

        $saveReview->execute();

        $reviewId = (int) $conn->insert_id;

        $saveReview->close();

        $responseCode = 201;
    }

    // Hitung ulang rating dan jumlah ulasan
    $stage = "hitung_rating";

    $averageQuery = $conn->prepare(
        "SELECT
            ROUND(AVG(rating), 2),
            COUNT(*)
         FROM ulasan
         WHERE Id_wisata = ?"
    );

    $averageQuery->bind_param(
        "s",
        $destinationId
    );

    $averageQuery->execute();

    $averageQuery->bind_result(
        $averageRating,
        $reviewCount
    );

    $averageQuery->fetch();

    $averageQuery->close();

    // Periksa kolom ringkasan pada tabel wisata
    $stage = "cek_kolom_wisata";

    $availableColumns = [];

    $columnResult = $conn->query(
        "SHOW COLUMNS FROM `wisata`"
    );

    while ($column = $columnResult->fetch_assoc()) {
        $availableColumns[] = $column["Field"];
    }

    $columnResult->close();

    $setParts = [];

    $hasAverageColumn = false;
    $hasCountColumn = false;

    if (in_array("rata_rata_rating", $availableColumns, true)) {
        $setParts[] = "rata_rata_rating = ?";
        $hasAverageColumn = true;

    } elseif (in_array("average_rating", $availableColumns, true)) {
        $setParts[] = "average_rating = ?";
        $hasAverageColumn = true;
    }

    if (in_array("jumlah_ulasan", $availableColumns, true)) {
        $setParts[] = "jumlah_ulasan = ?";
        $hasCountColumn = true;
    }

    // Perbarui ringkasan wisata
    if (!empty($setParts)) {

        $stage = "update_ringkasan";

        $updateSql = "
            UPDATE wisata
            SET " . implode(", ", $setParts) . "
            WHERE id_wisata = ?
        ";

        $update = $conn->prepare($updateSql);

        if ($hasAverageColumn && $hasCountColumn) {

            $update->bind_param(
                "dis",
                $averageRating,
                $reviewCount,
                $destinationId
            );

        } elseif ($hasAverageColumn) {

            $update->bind_param(
                "ds",
                $averageRating,
                $destinationId
            );

        } elseif ($hasCountColumn) {

            $update->bind_param(
                "is",
                $reviewCount,
                $destinationId
            );
        }

        $update->execute();
        $update->close();
    }

    // Simpan transaksi
    $stage = "commit_transaksi";

    $conn->commit();

    // Respons sukses
    $respond($responseCode, [
        "status" => "success",
        "message" => "Ulasan berhasil disimpan.",
        "data" => [
            "id_review" => $reviewId,
            "destination_id" => $destinationId,
            "rating" => $rating,
            "text" => $reviewText,
            "average_rating" => $averageRating === null
                ? null
                : (float) $averageRating,
            "review_count" => (int) $reviewCount
        ]
    ]);

} catch (Throwable $exception) {

    // Batalkan transaksi jika terjadi error
    if (isset($conn) && $conn instanceof mysqli) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }
    }

    // Catat detail error di log hosting
    error_log(
        "[DESTINATION_REVIEW_ERROR] " .
        "Stage: " . ($stage ?? "unknown") .
        " | Code: " . $exception->getCode() .
        " | Message: " . $exception->getMessage()
    );

    // Jangan tampilkan detail database kepada pengguna
    $respond(500, [
        "status" => "server_error",
        "message" => "Gagal menyimpan ulasan."
    ]);
}
