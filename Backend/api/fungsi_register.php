
<?php

header("Content-Type: application/json; charset=utf-8");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function respond(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function normalizePhone(string $phone): string
{
    return preg_replace('/[\s()-]/', '', $phone) ?? "";
}

// Hanya menerima POST
if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    header("Allow: POST");

    respond(405, [
        "status" => "validation_error",
        "message" => "Metode tidak diizinkan."
    ]);
}

// Ambil data form
$identity = trim((string)($_POST["identity"] ?? ""));
$password = $_POST["password"] ?? null;
$confirmPassword = $_POST["confirmPassword"] ?? null;

$email = "";
$phone = "";

// =====================================
// VALIDASI EMAIL / NOMOR TELEPON
// =====================================

if ($identity === "") {
    respond(422, [
        "status" => "validation_error",
        "field" => "identity",
        "message" => "Email/No telepon wajib di isi."
    ]);
}

if (filter_var($identity, FILTER_VALIDATE_EMAIL) !== false) {
    $email = strtolower($identity);
} else {
    $phone = normalizePhone($identity);

    if (preg_match('/^\+628[1-9][0-9]{6,11}$/', $phone) !== 1) {
        respond(422, [
            "status" => "validation_error",
            "field" => "identity",
            "message" => "Nomor telepon harus menggunakan awalan +62."
        ]);
    }
}

// =====================================
// VALIDASI PASSWORD
// =====================================

if (!is_string($password) || trim($password) === "") {
    respond(422, [
        "status" => "validation_error",
        "field" => "password",
        "message" => "Password wajib di isi."
    ]);
}

if (strlen($password) < 8) {
    respond(422, [
        "status" => "validation_error",
        "field" => "password",
        "message" => "Password harus terdiri dari minimal 8 karakter."
    ]);
}

if (!is_string($confirmPassword) || trim($confirmPassword) === "") {
    respond(422, [
        "status" => "validation_error",
        "field" => "confirmPassword",
        "message" => "Verifikasi password wajib di isi."
    ]);
}

if ($password !== $confirmPassword) {
    respond(422, [
        "status" => "validation_error",
        "field" => "confirmPassword",
        "message" => "Konfirmasi password tidak sesuai."
    ]);
}

$preferredCategoryId = filter_var(
    $_POST["preferred_category_id"] ?? null,
    FILTER_VALIDATE_INT
);
if ($preferredCategoryId === false || $preferredCategoryId === null || $preferredCategoryId < 1) {
    respond(422, [
        "status" => "validation_error",
        "field" => "preferred_category_id",
        "message" => "Pilih jenis wisata yang kamu sukai."
    ]);
}

$travelPurpose = $_POST["travel_purpose"] ?? "";
if (!is_string($travelPurpose) || !in_array($travelPurpose, ["family", "friends", "self_healing"], true)) {
    respond(422, [
        "status" => "validation_error",
        "field" => "travel_purpose",
        "message" => "Pilih tujuan perjalananmu."
    ]);
}

// =====================================
// PROSES DATABASE
// =====================================

$conn = null;

try {

    require_once __DIR__ . "/../database/koneksi.php";

    if (!($conn instanceof mysqli)) {
        throw new RuntimeException("Koneksi database tidak tersedia.");
    }

    // Periksa struktur tabel user
    $columns = $conn->query("SHOW COLUMNS FROM `user`");

    $emailAllowsNull = false;
    $phoneColumnExists = false;
    $nameColumnExists = false;

    while ($column = $columns->fetch_assoc()) {

        if (strcasecmp($column["Field"], "Email") === 0) {
            $emailAllowsNull = strtoupper($column["Null"]) === "YES";
        }

        if (strcasecmp($column["Field"], "No_telepon") === 0) {
            $phoneColumnExists = true;
        }

        if (strcasecmp($column["Field"], "Nama_user") === 0) {
            $nameColumnExists = true;
        }
    }

    $columns->free();

    if (!$nameColumnExists) {
        throw new RuntimeException("Kolom Nama_user tidak ditemukan.");
    }

    if ($phone !== "" && !$phoneColumnExists) {
        respond(503, [
            "status" => "server_error",
            "message" => "Kolom No_telepon belum tersedia pada database."
        ]);
    }

    if ($email === "" && !$emailAllowsNull) {
        respond(503, [
            "status" => "server_error",
            "message" => "Kolom Email harus memperbolehkan NULL."
        ]);
    }

    $checkCategory = $conn->prepare(
        "SELECT Id_kategori
         FROM kategori
         WHERE Id_kategori = ? AND aktif = 1
         LIMIT 1"
    );
    $checkCategory->bind_param("i", $preferredCategoryId);
    $checkCategory->execute();
    $checkCategory->store_result();
    $categoryIsActive = $checkCategory->num_rows === 1;
    $checkCategory->close();

    if (!$categoryIsActive) {
        respond(422, [
            "status" => "validation_error",
            "field" => "preferred_category_id",
            "message" => "Jenis wisata yang dipilih sudah tidak tersedia."
        ]);
    }

    // =====================================
    // CEK EMAIL
    // =====================================

    if ($email !== "") {

        $checkEmail = $conn->prepare(
            "SELECT Id_user
             FROM `user`
             WHERE LOWER(TRIM(Email)) = ?
             LIMIT 1"
        );

        $checkEmail->bind_param("s", $email);
        $checkEmail->execute();
        $checkEmail->store_result();

        $emailExists = $checkEmail->num_rows > 0;

        $checkEmail->close();

        // Cek akun Google jika tabel OAuth tersedia
        if (
            !$emailExists &&
            $conn->query(
                "SHOW TABLES LIKE 'user_oauth_account'"
            )->num_rows > 0
        ) {

            $checkGoogleEmail = $conn->prepare(
                "SELECT oa.Id_oauth_account
                 FROM user_oauth_account AS oa
                 INNER JOIN `user` AS u
                    ON u.Id_user = oa.Id_user
                 WHERE LOWER(TRIM(oa.email)) = ?
                 LIMIT 1"
            );

            $checkGoogleEmail->bind_param("s", $email);
            $checkGoogleEmail->execute();
            $checkGoogleEmail->store_result();

            $emailExists = $checkGoogleEmail->num_rows > 0;

            $checkGoogleEmail->close();
        }

        if ($emailExists) {
            respond(409, [
                "status" => "email_exists",
                "field" => "identity",
                "message" => "Email sudah terdaftar. Silakan gunakan email lain."
            ]);
        }
    }

    // =====================================
    // CEK NOMOR TELEPON
    // =====================================

    if ($phone !== "") {

        $checkPhone = $conn->prepare(
            "SELECT Id_user
             FROM `user`
             WHERE No_telepon = ?
             LIMIT 1"
        );

        $checkPhone->bind_param("s", $phone);
        $checkPhone->execute();
        $checkPhone->store_result();

        $phoneExists = $checkPhone->num_rows > 0;

        $checkPhone->close();

        if ($phoneExists) {
            respond(409, [
                "status" => "phone_exists",
                "field" => "identity",
                "message" => "Nomor telepon sudah terdaftar. Silakan gunakan nomor lain."
            ]);
        }
    }

    // =====================================
    // HASH PASSWORD
    // =====================================

    $passwordHash = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    if ($passwordHash === false) {
        throw new RuntimeException("Gagal membuat hash password.");
    }

    // =====================================
    // NAMA USER
    // =====================================

    $namaUser = "Pengguna";

    if ($email !== "") {

        $localPart = strstr($email, "@", true);

        if (is_string($localPart) && trim($localPart) !== "") {
            $namaUser = trim(
                str_replace(
                    [".", "_", "-"],
                    " ",
                    $localPart
                )
            );
        }
    }

    // =====================================
    // INSERT USER
    // =====================================

    $conn->begin_transaction();
    try {
        if ($phone === "") {
            $statement = $conn->prepare(
                "INSERT INTO `user`
                    (Nama_user, Email, Password)
                 VALUES (?, ?, ?)"
            );
            $statement->bind_param("sss", $namaUser, $email, $passwordHash);
        } else {
            $statement = $conn->prepare(
                "INSERT INTO `user`
                    (Nama_user, Email, No_telepon, Password)
                 VALUES (?, NULL, ?, ?)"
            );
            $statement->bind_param("sss", $namaUser, $phone, $passwordHash);
        }

        $statement->execute();
        $userId = (int) $conn->insert_id;
        $statement->close();

        $preferenceStatement = $conn->prepare(
            "INSERT INTO user_preference (Id_user, preferred_category_id, travel_purpose)
             VALUES (?, ?, ?)"
        );
        $preferenceStatement->bind_param(
            "iis",
            $userId,
            $preferredCategoryId,
            $travelPurpose
        );
        $preferenceStatement->execute();
        $preferenceStatement->close();
        $conn->commit();
    } catch (Throwable $writeException) {
        $conn->rollback();
        throw $writeException;
    }

    // =====================================
    // REGISTER BERHASIL
    // =====================================

    respond(201, [
        "status" => "success",
        "message" => "Pendaftaran berhasil.",
        "data" => [
            "id_user" => $userId,
            "email" => $email !== "" ? $email : null,
            "telepon" => $phone !== "" ? $phone : null,
            "preferred_category_id" => $preferredCategoryId,
            "travel_purpose" => $travelPurpose
        ]
    ]);

} catch (mysqli_sql_exception $exception) {

    error_log(
        "Register database error: " .
        $exception->getMessage()
    );

    // =====================================
    // PENANGANAN DUPLICATE KEY
    // =====================================

    if ((int)$exception->getCode() === 1062) {

        if ($conn instanceof mysqli) {

            try {

                if ($email !== "") {

                    $duplicate = $conn->prepare(
                        "SELECT Id_user
                         FROM `user`
                         WHERE LOWER(TRIM(Email)) = ?
                         LIMIT 1"
                    );

                    $duplicate->bind_param("s", $email);
                    $duplicate->execute();
                    $duplicate->store_result();

                    $emailDuplicate = $duplicate->num_rows > 0;

                    $duplicate->close();

                    if ($emailDuplicate) {
                        respond(409, [
                            "status" => "email_exists",
                            "field" => "identity",
                            "message" => "Email sudah terdaftar. Silakan gunakan email lain."
                        ]);
                    }
                }

                if ($phone !== "") {

                    $duplicate = $conn->prepare(
                        "SELECT Id_user
                         FROM `user`
                         WHERE No_telepon = ?
                         LIMIT 1"
                    );

                    $duplicate->bind_param("s", $phone);
                    $duplicate->execute();
                    $duplicate->store_result();

                    $phoneDuplicate = $duplicate->num_rows > 0;

                    $duplicate->close();

                    if ($phoneDuplicate) {
                        respond(409, [
                            "status" => "phone_exists",
                            "field" => "identity",
                            "message" => "Nomor telepon sudah terdaftar. Silakan gunakan nomor lain."
                        ]);
                    }
                }

            } catch (Throwable $checkError) {
                error_log(
                    "Register duplicate check error: " .
                    $checkError->getMessage()
                );
            }
        }

        respond(409, [
            "status" => "duplicate_conflict",
            "field" => "identity",
            "message" => "Data pendaftaran berbenturan dengan data unik di database. Periksa kembali email atau nomor telepon."
        ]);
    }

    respond(500, [
        "status" => "server_error",
        "message" => "Terjadi kesalahan server saat mendaftarkan akun."
    ]);

} catch (Throwable $exception) {

    error_log(
        "Register general error: " .
        $exception->getMessage()
    );

    respond(500, [
        "status" => "server_error",
        "message" => "Terjadi kesalahan server saat mendaftarkan akun."
    ]);
}
