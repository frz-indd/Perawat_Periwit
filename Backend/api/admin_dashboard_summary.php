<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
require_once __DIR__ . '/../middleware/auth.php';
adminOnly();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['status' => 'method_not_allowed', 'message' => 'Metode tidak diizinkan.']);
    exit;
}

/** Identifiers below are selected only from schema metadata, never request input. */
function dashboardTable(mysqli $db, array $candidates): ?string
{
    foreach ($candidates as $table) {
        $safe = $db->real_escape_string($table);
        $result = $db->query("SHOW TABLES LIKE '{$safe}'");
        if ($result && $result->num_rows > 0) return $table;
    }
    return null;
}

function dashboardColumns(mysqli $db, ?string $table): array
{
    if ($table === null) return [];
    $safe = str_replace('`', '``', $table);
    $result = $db->query("SHOW COLUMNS FROM `{$safe}`");
    $columns = [];
    while ($row = $result->fetch_assoc()) $columns[] = (string) $row['Field'];
    return $columns;
}

function dashboardColumn(array $columns, array $candidates): ?string
{
    foreach ($candidates as $candidate) {
        foreach ($columns as $column) {
            if (strcasecmp($column, $candidate) === 0) return $column;
        }
    }
    return null;
}

function dashboardQuote(?string $identifier): string
{
    if ($identifier === null) throw new RuntimeException('Kolom database yang diperlukan tidak ditemukan.');
    return '`' . str_replace('`', '``', $identifier) . '`';
}

function dashboardCount(mysqli $db, ?string $table, string $label): int
{
    if ($table === null) throw new RuntimeException("Tabel {$label} tidak ditemukan di database.");
    $safe = dashboardQuote($table);
    $cols = dashboardColumns($db, $table);
    $whereParts = [];

    if (in_array($table, ['user', 'users', 'pengguna'], true)) {
        $roleCol = dashboardColumn($cols, ['role']);
        if ($roleCol !== null) {
            $whereParts[] = "(" . dashboardQuote($roleCol) . " = 0 OR " . dashboardQuote($roleCol) . " = 'user' OR " . dashboardQuote($roleCol) . " = '0')";
        }
    }

    if (in_array($table, ['wisata', 'kategori', 'categories'], true)) {
        $aktifCol = dashboardColumn($cols, ['aktif', 'is_active', 'status']);
        if ($aktifCol !== null) {
            $whereParts[] = "(" . dashboardQuote($aktifCol) . " = 1 OR " . dashboardQuote($aktifCol) . " = '1')";
        }
    }

    $where = $whereParts !== [] ? " WHERE " . implode(" AND ", $whereParts) : "";
    $result = $db->query("SELECT COUNT(*) AS total FROM {$safe}{$where}");
    return (int) ($result->fetch_assoc()['total'] ?? 0);
}

/** Match the admin reviews list, which only includes rows joined to a user and destination. */
function dashboardReviewCount(mysqli $db, ?string $reviewTable, ?string $userTable, ?string $destinationTable): int
{
    if ($reviewTable === null || $userTable === null || $destinationTable === null) {
        return dashboardCount($db, $reviewTable, 'ulasan');
    }

    $reviewColumns = dashboardColumns($db, $reviewTable);
    $userColumns = dashboardColumns($db, $userTable);
    $destinationColumns = dashboardColumns($db, $destinationTable);
    $reviewUserId = dashboardColumn($reviewColumns, ['Id_user', 'id_user', 'user_id']);
    $reviewDestinationId = dashboardColumn($reviewColumns, ['Id_wisata', 'id_wisata', 'wisata_id', 'destination_id']);
    $userId = dashboardColumn($userColumns, ['Id_user', 'id_user', 'id']);
    $destinationId = dashboardColumn($destinationColumns, ['id_wisata', 'Id_wisata', 'id']);
    if ($reviewUserId === null || $reviewDestinationId === null || $userId === null || $destinationId === null) {
        return dashboardCount($db, $reviewTable, 'ulasan');
    }

    $sql = 'SELECT COUNT(*) AS total FROM ' . dashboardQuote($reviewTable) . ' r'
        . ' INNER JOIN ' . dashboardQuote($userTable) . ' u ON r.' . dashboardQuote($reviewUserId) . ' = u.' . dashboardQuote($userId)
        . ' INNER JOIN ' . dashboardQuote($destinationTable) . ' w ON r.' . dashboardQuote($reviewDestinationId) . ' = w.' . dashboardQuote($destinationId);
    $result = $db->query($sql);
    return (int) ($result->fetch_assoc()['total'] ?? 0);
}

/**
 * Compare today's live totals with the latest recorded total from last month.
 * This measures net change, including removals, unlike comparing monthly inserts.
 * A null delta means no historical baseline has been recorded yet.
 */
function dashboardSnapshotDeltas(mysqli $db, array $totals): array
{
    $empty = array_fill_keys(array_keys($totals), null);
    try {
        $db->query(
            "CREATE TABLE IF NOT EXISTS `admin_dashboard_metric_snapshots` ("
            . "`snapshot_date` DATE NOT NULL PRIMARY KEY,"
            . "`total_wisata` BIGINT UNSIGNED NOT NULL,"
            . "`total_kategori` BIGINT UNSIGNED NOT NULL,"
            . "`total_ulasan` BIGINT UNSIGNED NOT NULL,"
            . "`total_pengguna` BIGINT UNSIGNED NOT NULL,"
            . "`updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
            . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        $today = new DateTimeImmutable('today');
        $todayKey = $today->format('Y-m-d');
        $save = $db->prepare(
            'INSERT INTO `admin_dashboard_metric_snapshots` '
            . '(`snapshot_date`, `total_wisata`, `total_kategori`, `total_ulasan`, `total_pengguna`) '
            . 'VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE '
            . '`total_wisata` = VALUES(`total_wisata`), '
            . '`total_kategori` = VALUES(`total_kategori`), '
            . '`total_ulasan` = VALUES(`total_ulasan`), '
            . '`total_pengguna` = VALUES(`total_pengguna`)'
        );
        $wisataTotal = (int) $totals['total_wisata'];
        $categoryTotal = (int) $totals['total_kategori'];
        $reviewTotal = (int) $totals['total_ulasan'];
        $userTotal = (int) $totals['total_pengguna'];
        $save->bind_param('siiii', $todayKey, $wisataTotal, $categoryTotal, $reviewTotal, $userTotal);
        $save->execute();
        $save->close();

        $monthStart = new DateTimeImmutable('first day of this month');
        $previousStart = $monthStart->modify('-1 month');
        $previousEnd = $monthStart->modify('-1 day');
        $find = $db->prepare(
            'SELECT `snapshot_date`, `total_wisata`, `total_kategori`, `total_ulasan`, `total_pengguna` '
            . 'FROM `admin_dashboard_metric_snapshots` WHERE `snapshot_date` BETWEEN ? AND ? '
            . 'ORDER BY `snapshot_date` DESC LIMIT 1'
        );
        $startKey = $previousStart->format('Y-m-d');
        $endKey = $previousEnd->format('Y-m-d');
        $find->bind_param('ss', $startKey, $endKey);
        $find->execute();
        $baseline = $find->get_result()->fetch_assoc();
        $find->close();
        if (!is_array($baseline)) return $empty;

        $deltas = [];
        foreach ($totals as $key => $value) {
            $deltas[$key] = (int) $value - (int) $baseline[$key];
        }
        return $deltas;
    } catch (Throwable $exception) {
        error_log('Admin dashboard metric snapshot error: ' . $exception->getMessage());
        return $empty;
    }
}

try {
    require_once __DIR__ . '/../database/koneksi.php';
    if (!$conn instanceof mysqli) {
        throw new RuntimeException('Koneksi database tidak tersedia. Periksa Backend/database/database.local.php.');
    }
    $conn->set_charset('utf8mb4');

    // Nama tabel disesuaikan otomatis dengan variasi skema yang umum dipakai project.
    $wisataTable = dashboardTable($conn, ['wisata']);
    $kategoriTable = dashboardTable($conn, ['kategori', 'categories']);
    $ulasanTable = dashboardTable($conn, ['ulasan', 'reviews', 'review']);
    $userTable = dashboardTable($conn, ['user', 'users', 'pengguna']);

    $recent = [];
    if ($wisataTable !== null) {
        $wCols = dashboardColumns($conn, $wisataTable);
        $wId = dashboardColumn($wCols, ['id_wisata', 'Id_wisata', 'id']);
        $wName = dashboardColumn($wCols, ['nama_wisata', 'Nama_wisata', 'nama', 'name']);
        $wRegion = dashboardColumn($wCols, ['domisili', 'wilayah', 'kabupaten', 'lokasi', 'alamat']);
        $wCategory = dashboardColumn($wCols, ['id_kategori', 'Id_kategori', 'category_id']);
        $wCreated = dashboardColumn($wCols, ['created_at', 'tanggal_ditambahkan', 'tanggal_input', 'createdAt']);
        $wAktif = dashboardColumn($wCols, ['aktif', 'is_active', 'status']);

        // Pastikan kolom created_at tersedia jika belum ada agar urutan data wisata selalu akurat
        if ($wCreated === null) {
            try {
                $conn->query("ALTER TABLE `{$wisataTable}` ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
                $wCols = dashboardColumns($conn, $wisataTable);
                $wCreated = dashboardColumn($wCols, ['created_at', 'tanggal_ditambahkan', 'tanggal_input', 'createdAt']);
            } catch (Throwable $ignored) {}
        }

        if ($wId !== null && $wName !== null) {
            $select = [
                'w.' . dashboardQuote($wId) . ' AS id_wisata',
                'w.' . dashboardQuote($wName) . ' AS nama_wisata',
                ($wRegion !== null ? 'w.' . dashboardQuote($wRegion) : "'-'") . ' AS wilayah',
                ($wCreated !== null ? 'w.' . dashboardQuote($wCreated) : 'NULL') . ' AS tanggal_ditambahkan',
                "'-' AS kategori",
                "'' AS foto"
            ];
            $joins = '';

            if ($wCategory !== null && $kategoriTable !== null) {
                $kCols = dashboardColumns($conn, $kategoriTable);
                $kId = dashboardColumn($kCols, ['Id_kategori', 'id_kategori', 'id', 'category_id']);
                $kName = dashboardColumn($kCols, ['nama_kategori', 'Nama_kategori', 'nama', 'name']);
                if ($kId !== null && $kName !== null) {
                    $select[4] = 'k.' . dashboardQuote($kName) . ' AS kategori';
                    $joins = ' LEFT JOIN ' . dashboardQuote($kategoriTable) . ' k ON k.' . dashboardQuote($kId) . ' = w.' . dashboardQuote($wCategory);
                }
            }

            $photoTable = dashboardTable($conn, ['foto_wisata', 'wisata_foto', 'destination_photos']);
            if ($photoTable !== null) {
                $fCols = dashboardColumns($conn, $photoTable);
                $fDestination = dashboardColumn($fCols, ['id_wisata', 'Id_wisata', 'wisata_id', 'destination_id']);
                $fUrl = dashboardColumn($fCols, ['link_foto', 'url_foto', 'foto', 'path', 'image_url', 'gambar']);
                $fId = dashboardColumn($fCols, ['Id_foto', 'id_foto', 'id']);
                if ($fDestination !== null && $fUrl !== null) {
                    // Gunakan foto paling baru, sama seperti data wisata admin.
                    $photoOrder = $fId !== null ? ' ORDER BY ' . dashboardQuote($fId) . ' DESC' : '';
                    $select[5] = '(SELECT fp.' . dashboardQuote($fUrl) . ' FROM ' . dashboardQuote($photoTable) . ' fp WHERE fp.' . dashboardQuote($fDestination) . ' = w.' . dashboardQuote($wId) . $photoOrder . ' LIMIT 1) AS foto';
                }
            }

            $whereClause = $wAktif !== null ? ' WHERE (w.' . dashboardQuote($wAktif) . ' = 1 OR w.' . dashboardQuote($wAktif) . " = '1')" : '';
            $order = $wCreated !== null
                ? 'w.' . dashboardQuote($wCreated) . ' DESC, w.' . dashboardQuote($wId) . ' DESC'
                : 'w.' . dashboardQuote($wId) . ' DESC';
            $sql = 'SELECT ' . implode(', ', $select) . ' FROM ' . dashboardQuote($wisataTable) . ' w' . $joins . $whereClause . ' ORDER BY ' . $order . ' LIMIT 5';
            $result = $conn->query($sql);
            while ($row = $result->fetch_assoc()) {
                $date = $row['tanggal_ditambahkan'] ?? null;
                $formattedDate = '-';
                if (!empty($date)) {
                    $ts = strtotime((string)$date);
                    if ($ts !== false && $ts > 0) {
                        $formattedDate = date('d/m/Y', $ts);
                    }
                }
                $recent[] = [
                    'id' => (string) ($row['id_wisata'] ?? ''),
                    'nama_wisata' => (string) ($row['nama_wisata'] ?? '-'),
                    'wilayah' => (string) ($row['wilayah'] ?? '-'),
                    'kategori' => (string) ($row['kategori'] ?? '-'),
                    'foto' => trim((string) ($row['foto'] ?? '')),
                    'tanggal_ditambahkan' => $formattedDate
                ];
            }
        }
    }

    $totals = [
        'total_wisata' => dashboardCount($conn, $wisataTable, 'wisata'),
        'total_kategori' => dashboardCount($conn, $kategoriTable, 'kategori'),
        'total_ulasan' => dashboardReviewCount($conn, $ulasanTable, $userTable, $wisataTable),
        'total_pengguna' => dashboardCount($conn, $userTable, 'user/pengguna')
    ];
    $trends = dashboardSnapshotDeltas($conn, $totals);

    echo json_encode([
        'status' => 'success',
        'message' => 'Ringkasan dashboard berhasil diambil.',
        'data' => [
            'total_wisata' => $totals['total_wisata'],
            'total_kategori' => $totals['total_kategori'],
            'total_ulasan' => $totals['total_ulasan'],
            'total_pengguna' => $totals['total_pengguna'],
            'tren' => $trends,
            'wisata_terbaru' => $recent
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $exception) {
    error_log('Admin dashboard summary error: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'server_error',
        'message' => 'Gagal mengambil ringkasan dashboard. ' . $exception->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}
