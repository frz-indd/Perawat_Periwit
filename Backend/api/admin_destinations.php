<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../database/koneksi.php';
adminOnly();

function respond(array $data, int $code=200): void { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE); exit; }
function destinationColumns(mysqli $conn): array {
    $result = $conn->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wisata'");
    $columns = [];
    while ($row = $result->fetch_assoc()) $columns[(string)$row['COLUMN_NAME']] = true;
    return $columns;
}
/** Pastikan kolom harga weekend tersedia. Versi lama yang melewatkan kolom ini
 *  akan membuat nilai weekend baru diam-diam kembali mengikuti harga weekday. */
function ensureWeekendPriceColumn(mysqli $conn): array {
    $columns = destinationColumns($conn);
    if (!isset($columns['harga_tiket_weekend'])) {
        try {
            $conn->query("ALTER TABLE wisata ADD COLUMN harga_tiket_weekend DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER harga_tiket");
        } catch (Throwable $e) {
            // Bisa jadi request lain baru saja menambahkan kolom tersebut.
            $columns = destinationColumns($conn);
            if (!isset($columns['harga_tiket_weekend'])) {
                throw new RuntimeException('Kolom harga tiket weekend belum tersedia. Jalankan migrasi Backend/database/migrations/20261201_add_harga_tiket_weekend.sql atau berikan izin ALTER pada user database.', 0, $e);
            }
        }
        $columns = destinationColumns($conn);
        if (isset($columns['harga_tiket_weekend'])) {
            $conn->query('UPDATE wisata SET harga_tiket_weekend = harga_tiket WHERE harga_tiket_weekend = 0');
        }
    }
    return $columns;
}
function ensureParkingPriceColumn(mysqli $conn): array {
    $columns = destinationColumns($conn);
    if (!isset($columns['harga_parkir'])) {
        try {
            $conn->query("ALTER TABLE wisata ADD COLUMN harga_parkir DECIMAL(10,2) UNSIGNED NOT NULL DEFAULT 0.00 AFTER harga_tiket");
        } catch (Throwable $e) {
            $columns = destinationColumns($conn);
            if (!isset($columns['harga_parkir'])) {
                throw new RuntimeException('Kolom harga parkir belum tersedia. Jalankan migrasi Backend/database/destination_parking_price_migration.sql atau berikan izin ALTER pada user database.', 0, $e);
            }
        }
        $columns = destinationColumns($conn);
    }
    return $columns;
}
function executeDestinationWrite(mysqli $conn, string $sql, string $types, array $values): mysqli_stmt {
    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $refs = [$types];
        foreach ($values as $key => $value) $refs[] = &$values[$key];
        call_user_func_array([$stmt, 'bind_param'], $refs);
    }
    $stmt->execute();
    return $stmt;
}
function destinationGooglePlaceId(): string {
    $value = $_POST['google_place_id'] ?? '';
    if (!is_string($value)) {
        respond(['status'=>'error','message'=>'Google Place ID tidak valid.'],400);
    }
    $placeId = trim($value);
    if ($placeId !== '' && (strlen($placeId) > 255 || preg_match('/^[A-Za-z0-9_-]+$/D', $placeId) !== 1)) {
        respond(['status'=>'error','message'=>'Google Place ID tidak valid.'],400);
    }
    return $placeId;
}
function destinationPhotoLink(): ?string {
    $value = $_POST['image_url'] ?? '';
    if (!is_string($value)) {
        respond(['status'=>'error','message'=>'Tautan foto tidak valid.'],400);
    }
    $value = trim($value);
    if ($value === '') return null;
    if (strlen($value) > 2048) {
        respond(['status'=>'error','message'=>'Tautan foto terlalu panjang.'],400);
    }
    $parts = parse_url($value);
    if (!is_array($parts) || strtolower((string)($parts['scheme'] ?? '')) !== 'https'
        || isset($parts['user']) || isset($parts['pass'])
        || (isset($parts['port']) && (int)$parts['port'] !== 443)) {
        respond(['status'=>'error','message'=>'Gunakan tautan foto HTTPS Google yang valid.'],400);
    }

    $host = strtolower((string)($parts['host'] ?? ''));
    if ($host === 'drive.google.com') {
        parse_str((string)($parts['query'] ?? ''), $query);
        $fileId = is_string($query['id'] ?? null) ? $query['id'] : '';
        if ($fileId === '' && preg_match('~^/file/d/([A-Za-z0-9_-]{10,200})(?:/|$)~', (string)($parts['path'] ?? ''), $match)) {
            $fileId = $match[1];
        }
        if (preg_match('/^[A-Za-z0-9_-]{10,200}$/D', $fileId) !== 1) {
            respond(['status'=>'error','message'=>'Tautan Google Drive harus berupa tautan berbagi file foto yang valid.'],400);
        }
        return 'https://drive.google.com/thumbnail?id=' . rawurlencode($fileId) . '&sz=w1600';
    }

    if (preg_match('/^lh[0-9]+\.googleusercontent\.com$/D', $host) === 1 && strlen($value) <= 600) {
        return $value;
    }

    respond(['status'=>'error','message'=>'Gunakan tautan berbagi Google Drive atau URL gambar langsung Google Photos (lh*.googleusercontent.com).'],400);
}
function destinationPhotoFileProvided(): bool {
    return isset($_FILES['image'])
        && is_array($_FILES['image'])
        && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}
function insertDestinationPhoto(mysqli $conn, string $id, string $photo): void {
    $base = basename($photo);
    try {
        $p = $conn->prepare('INSERT INTO foto_wisata (id_wisata,Nama_Foto,link_foto) VALUES (?,?,?)');
        $p->bind_param('sss', $id, $base, $photo);
        $p->execute();
    } catch (Throwable $e) {
        $msg = $e->getMessage();
        if (strpos($msg, 'PRIMARY') === false && strpos($msg, 'Id_foto') === false && strpos($msg, 'default value') === false) {
            throw $e;
        }
        $nextRes = $conn->query('SELECT COALESCE(MAX(Id_foto), 0) + 1 AS next_id FROM foto_wisata FOR UPDATE');
        $nextId = (int) ($nextRes->fetch_assoc()['next_id'] ?? 1);
        $p = $conn->prepare('INSERT INTO foto_wisata (Id_foto,id_wisata,Nama_Foto,link_foto) VALUES (?,?,?,?)');
        $p->bind_param('isss', $nextId, $id, $base, $photo);
        $p->execute();
    }
}
function uploadPhoto(mysqli $conn, string $id): ?string {
    if (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f=$_FILES['image'];
    if ($f['error'] !== UPLOAD_ERR_OK) respond(['status'=>'error','message'=>'Foto gagal diunggah.'],400);
    if ($f['size'] > 10*1024*1024) respond(['status'=>'error','message'=>'Ukuran foto maksimal 10MB.'],400);
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext=['image/jpeg'=>'jpg','image/png'=>'png'][$mime] ?? null;
    if (!$ext) respond(['status'=>'error','message'=>'Format foto harus JPG atau PNG.'],400);
    $dir=__DIR__.'/../../FrontEnd/assets/images/wisata';
    if (!is_dir($dir) && !mkdir($dir,0755,true)) respond(['status'=>'error','message'=>'Folder penyimpanan foto tidak dapat dibuat.'],500);
    $name='wisata_'.preg_replace('/[^A-Za-z0-9_-]/','',$id).'_'.bin2hex(random_bytes(5)).'.'.$ext;
    if (!move_uploaded_file($f['tmp_name'],$dir.'/'.$name)) respond(['status'=>'error','message'=>'Foto gagal disimpan.'],500);
    return 'FrontEnd/assets/images/wisata/'.$name;
}
function destinationId(mysqli $conn, string $domisili): string {
    $prefix = stripos($domisili,'Majalengka') !== false ? 'M' : 'K';
    $stmt=$conn->prepare('SELECT COALESCE(MAX(CAST(SUBSTRING(id_wisata,2) AS UNSIGNED)),0)+1 AS next_id FROM wisata WHERE id_wisata LIKE CONCAT(?, "%")');
    $stmt->bind_param('s',$prefix); $stmt->execute(); $n=(int)$stmt->get_result()->fetch_assoc()['next_id'];
    return $prefix.str_pad((string)$n,5,'0',STR_PAD_LEFT);
}
$method=$_SERVER['REQUEST_METHOD']??'GET';
if ($method==='POST' && ($_POST['_method']??'')==='PUT') $method='PUT';
try {
 if ($method==='GET') {
    // Kolom tambahan pada beberapa instalasi mungkin belum dimigrasikan.
    // Data tabel tetap dimuat dengan nilai default agar halaman tidak gagal total.
    $columnCheck = $conn->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'wisata'");
    $availableColumns = [];
    while ($columnRow = $columnCheck->fetch_assoc()) $availableColumns[] = (string)$columnRow['COLUMN_NAME'];
    // Upayakan migrasi sebelum form edit membaca nilai weekend, agar harga
    // weekday lama tidak keliru dianggap sebagai harga weekend yang tersimpan.
    if (!in_array('harga_tiket_weekend', $availableColumns, true)) {
        try {
            $availableColumns = array_keys(ensureWeekendPriceColumn($conn));
        } catch (Throwable $migrationError) {
            error_log('admin_destinations weekend migration on GET: '.$migrationError->getMessage());
        }
    }
    if (!in_array('harga_parkir', $availableColumns, true)) {
        try {
            $availableColumns = array_keys(ensureParkingPriceColumn($conn));
        } catch (Throwable $migrationError) {
            error_log('admin_destinations parking migration on GET: '.$migrationError->getMessage());
        }
    }
    $hasColumn = static function (string $column) use ($availableColumns): bool {
        return in_array($column, $availableColumns, true);
    };
    $weekendSelect = $hasColumn('harga_tiket_weekend') ? 'w.harga_tiket_weekend' : 'w.harga_tiket';
    $parkingSelect = $hasColumn('harga_parkir') ? 'w.harga_parkir' : '0';
    $daysSelect = $hasColumn('hari_operasional') ? 'w.hari_operasional' : "''";
    $hoursSelect = $hasColumn('jam_operasional') ? 'w.jam_operasional' : "''";
    $googlePlaceIdSelect = $hasColumn('google_place_id') ? 'w.google_place_id' : 'NULL';
    $search=trim((string)($_GET['search']??'')); $region=trim((string)($_GET['kabupaten']??'')); $category=trim((string)($_GET['category']??'')); $id=trim((string)($_GET['id']??''));
    $page=max(1,(int)($_GET['page']??1)); $limit=min(1000,max(1,(int)($_GET['per_page']??10))); $offset=($page-1)*$limit;
    $where=['w.aktif=1']; $params=[]; $types='';
    if($search!==''){ $where[]='w.nama_wisata LIKE ?'; $params[]="%$search%"; $types.='s'; }
    if($region!==''){ $where[]='w.domisili=?'; $params[]=$region; $types.='s'; }
    if($category!=='' && ctype_digit($category)){ $where[]='w.id_kategori=?'; $params[]=(int)$category; $types.='i'; }
    if($id!==''){ $where[]='w.id_wisata=?'; $params[]=$id; $types.='s'; }
    $whereSql='WHERE '.implode(' AND ',$where);
    $count=$conn->prepare("SELECT COUNT(*) total FROM wisata w $whereSql"); if($types) $count->bind_param($types,...$params); $count->execute(); $total=(int)$count->get_result()->fetch_assoc()['total'];
    $sql="SELECT w.id_wisata,w.nama_wisata,w.deskripsi,w.domisili,w.harga_tiket,{$weekendSelect} AS harga_tiket_weekend,{$parkingSelect} AS harga_parkir,w.alamat,w.Maps_Wisata,{$googlePlaceIdSelect} AS google_place_id,w.jam_buka,w.jam_tutup,{$daysSelect} AS hari_operasional,{$hoursSelect} AS jam_operasional,w.latitude,w.longitude,w.id_kategori,k.nama_kategori,(SELECT AVG(u.rating) FROM ulasan u WHERE u.Id_wisata=w.id_wisata) rating,(SELECT f.link_foto FROM foto_wisata f WHERE f.id_wisata=w.id_wisata ORDER BY f.Id_foto DESC LIMIT 1) image FROM wisata w LEFT JOIN kategori k ON k.Id_kategori=w.id_kategori $whereSql ORDER BY w.nama_wisata LIMIT ? OFFSET ?";
    $stmt=$conn->prepare($sql); $bt=$types.'ii'; $bv=array_merge($params,[$limit,$offset]); $stmt->bind_param($bt,...$bv); $stmt->execute(); $rs=$stmt->get_result(); $data=[];
    while($r=$rs->fetch_assoc()) $data[]=['id'=>$r['id_wisata'],'name'=>$r['nama_wisata'],'region'=>$r['domisili'],'kabupaten'=>$r['domisili'],'category'=>$r['nama_kategori']??'-','category_detail'=>['id'=>(int)$r['id_kategori'],'name'=>$r['nama_kategori']??''],'price'=>(float)$r['harga_tiket'],'weekday_price'=>(float)$r['harga_tiket'],'weekend_price'=>(float)($r['harga_tiket_weekend']??$r['harga_tiket']),'parking_price'=>(float)($r['harga_parkir']??0),'rating'=>$r['rating']!==null?round((float)$r['rating'],1):null,'maps_url'=>$r['Maps_Wisata'],'google_place_id'=>$r['google_place_id']!==null?(string)$r['google_place_id']:'','image'=>$r['image'],'image_url'=>$r['image'],'description'=>$r['deskripsi'],'address'=>$r['alamat'],'open_time'=>$r['jam_buka'],'close_time'=>$r['jam_tutup'],'operating_days'=>$r['hari_operasional'],'operating_hours'=>$r['jam_operasional'],'latitude'=>$r['latitude'],'longitude'=>$r['longitude']];
    respond(['status'=>'success','total'=>$total,'total_data'=>$total,'total_page'=>(int)ceil($total/$limit),'current_page'=>$page,'per_page'=>$limit,'data'=>$data]);
 }
 if($method==='POST') {
    $name=trim((string)($_POST['name']??'')); $region=trim((string)($_POST['domisili']??$_POST['kabupaten_id']??'')); $cat=(int)($_POST['category_id']??0); $price=(float)($_POST['price']??0); $weekendRaw=trim((string)($_POST['weekend_price']??'')); $weekendPrice=(float)($weekendRaw!==''?$weekendRaw:$price); $parkingRaw=trim((string)($_POST['parking_price']??'')); if($parkingRaw!=='' && (!is_numeric($parkingRaw)||(float)$parkingRaw<0)) respond(['status'=>'error','message'=>'Harga tiket parkir tidak valid.'],400); $parkingPrice=(float)($parkingRaw!==''?$parkingRaw:0); $maps=trim((string)($_POST['maps_url']??'')); $googlePlaceId=destinationGooglePlaceId(); $description=trim((string)($_POST['description']??'')); $days=trim((string)($_POST['operating_days']??'')); $hours=trim((string)($_POST['operating_hours']??'')); $openTime=trim((string)($_POST['open_time']??'')); $closeTime=trim((string)($_POST['close_time']??''));
    $latitudeRaw=trim((string)($_POST['latitude']??'')); $longitudeRaw=trim((string)($_POST['longitude']??''));
    if($name===''||$region===''||$cat<1) respond(['status'=>'error','message'=>'Nama wisata, wilayah, dan kategori wajib diisi.'],400);
    $duplicate=$conn->prepare('SELECT id_wisata FROM wisata WHERE LOWER(nama_wisata)=LOWER(?) AND aktif=1'); $duplicate->bind_param('s',$name); $duplicate->execute(); $duplicateRow=$duplicate->get_result()->fetch_assoc(); if($duplicateRow) respond(['status'=>'error','message'=>'Nama wisata sudah terdaftar. Gunakan nama destinasi wisata yang berbeda.'],409);
    if(($latitudeRaw==='')!==($longitudeRaw==='')) respond(['status'=>'error','message'=>'Latitude dan longitude harus diisi bersama.'],400);
    if($latitudeRaw!=='' && (!is_numeric($latitudeRaw)||!is_numeric($longitudeRaw)||(float)$latitudeRaw < -90||(float)$latitudeRaw > 90||(float)$longitudeRaw < -180||(float)$longitudeRaw > 180)) respond(['status'=>'error','message'=>'Koordinat latitude atau longitude tidak valid.'],400);
    $photoLink = destinationPhotoLink();
    $hasPhotoFile = destinationPhotoFileProvided();
    if ($photoLink !== null && $hasPhotoFile) respond(['status'=>'error','message'=>'Pilih unggah file foto atau gunakan tautan foto, jangan keduanya.'],400);
    if (!$hasPhotoFile && $photoLink === null) respond(['status'=>'error','message'=>'Foto destinasi wajib diunggah atau tautannya diisi.'],400);
    $latitude=$latitudeRaw===''?null:(float)$latitudeRaw; $longitude=$longitudeRaw===''?null:(float)$longitudeRaw;
    $check=$conn->prepare('SELECT Id_kategori FROM kategori WHERE Id_kategori=? AND aktif=1'); $check->bind_param('i',$cat); $check->execute(); if(!$check->get_result()->fetch_assoc()) respond(['status'=>'error','message'=>'Kategori tidak ditemukan.'],400);
    $id=destinationId($conn,$region);
    $openTime = $openTime !== '' ? $openTime : null; $closeTime = $closeTime !== '' ? $closeTime : null;
    // Kolom hasil migrasi bersifat opsional pada instalasi lama. Susun INSERT
    // hanya dari kolom yang benar-benar tersedia agar tambah wisata tidak gagal.
    $columns = ensureWeekendPriceColumn($conn);
    $columns = ensureParkingPriceColumn($conn);
    if ($googlePlaceId !== '' && !isset($columns['google_place_id'])) {
        respond(['status'=>'error','message'=>'Jalankan migrasi google_place_id_migration.sql sebelum menyimpan Google Place ID.'],409);
    }
    $photo = $hasPhotoFile ? uploadPhoto($conn,$id) : $photoLink;
    $conn->begin_transaction();
    $insertFields = ['id_wisata','id_kategori','nama_wisata','deskripsi','domisili','harga_tiket','Maps_Wisata','aktif'];
    $insertValues = [$id,$cat,$name,$description,$region,$price,$maps,1];
    $insertTypes = 'sisssdsi';
    $optional = [
        'hari_operasional'=>[$days,'s'], 'jam_operasional'=>[$hours,'s'],
        'harga_tiket_weekend'=>[$weekendPrice,'d'], 'harga_parkir'=>[$parkingPrice,'d'],
        'jam_buka'=>[$openTime,'s'], 'jam_tutup'=>[$closeTime,'s'],
        'latitude'=>[$latitude,'d'], 'longitude'=>[$longitude,'d'],
        'google_place_id'=>[$googlePlaceId !== '' ? $googlePlaceId : null,'s']
    ];
    foreach ($optional as $column=>$entry) if (isset($columns[$column])) { $insertFields[]=$column; $insertValues[]=$entry[0]; $insertTypes.=$entry[1]; }
    $marks = implode(',', array_fill(0,count($insertFields),'?'));
    $stmt = executeDestinationWrite($conn,'INSERT INTO wisata ('.implode(',',$insertFields).') VALUES ('.$marks.')',$insertTypes,$insertValues);
    if($photo){ insertDestinationPhoto($conn, $id, $photo); }
    $conn->commit();
    respond(['status'=>'success','message'=>'Data wisata berhasil ditambahkan.','data'=>['id'=>$id]],201);
 }
 if($method==='PUT') {
    $id=trim((string)($_GET['id']??'')); if($id==='') respond(['status'=>'error','message'=>'ID wisata tidak valid.'],400);
    $name=trim((string)($_POST['name']??'')); $region=trim((string)($_POST['domisili']??$_POST['kabupaten_id']??'')); $cat=(int)($_POST['category_id']??0); $price=(float)($_POST['price']??0); $weekendRaw=trim((string)($_POST['weekend_price']??'')); $weekendPrice=(float)($weekendRaw!==''?$weekendRaw:$price); $parkingRaw=trim((string)($_POST['parking_price']??'')); if($parkingRaw!=='' && (!is_numeric($parkingRaw)||(float)$parkingRaw<0)) respond(['status'=>'error','message'=>'Harga tiket parkir tidak valid.'],400); $parkingPrice=(float)($parkingRaw!==''?$parkingRaw:0); $maps=trim((string)($_POST['maps_url']??'')); $googlePlaceId=destinationGooglePlaceId(); $description=trim((string)($_POST['description']??'')); $days=trim((string)($_POST['operating_days']??'')); $hours=trim((string)($_POST['operating_hours']??'')); $openTime=trim((string)($_POST['open_time']??'')); $closeTime=trim((string)($_POST['close_time']??''));
    $latitudeRaw=trim((string)($_POST['latitude']??'')); $longitudeRaw=trim((string)($_POST['longitude']??''));
    if($name===''||$region===''||$cat<1) respond(['status'=>'error','message'=>'Nama wisata, wilayah, dan kategori wajib diisi.'],400);
    $duplicate=$conn->prepare('SELECT id_wisata FROM wisata WHERE LOWER(nama_wisata)=LOWER(?) AND aktif=1 AND id_wisata<>?'); $duplicate->bind_param('ss',$name,$id); $duplicate->execute(); if($duplicate->get_result()->fetch_assoc()) respond(['status'=>'error','message'=>'Nama wisata sudah terdaftar. Gunakan nama destinasi wisata yang berbeda.'],409);
    if(($latitudeRaw==='')!==($longitudeRaw==='')) respond(['status'=>'error','message'=>'Latitude dan longitude harus diisi bersama.'],400);
    if($latitudeRaw!=='' && (!is_numeric($latitudeRaw)||!is_numeric($longitudeRaw)||(float)$latitudeRaw < -90||(float)$latitudeRaw > 90||(float)$longitudeRaw < -180||(float)$longitudeRaw > 180)) respond(['status'=>'error','message'=>'Koordinat latitude atau longitude tidak valid.'],400);
    $photoLink = destinationPhotoLink();
    $hasPhotoFile = destinationPhotoFileProvided();
    if ($photoLink !== null && $hasPhotoFile) respond(['status'=>'error','message'=>'Pilih unggah file foto atau gunakan tautan foto, jangan keduanya.'],400);
    $latitude=$latitudeRaw===''?null:(float)$latitudeRaw; $longitude=$longitudeRaw===''?null:(float)$longitudeRaw;
    $openTime = $openTime !== '' ? $openTime : null; $closeTime = $closeTime !== '' ? $closeTime : null;
    // UPDATE juga kompatibel dengan database yang belum menjalankan seluruh migrasi.
    $columns = ensureWeekendPriceColumn($conn);
    $columns = ensureParkingPriceColumn($conn);
    if ($googlePlaceId !== '' && !isset($columns['google_place_id'])) {
        respond(['status'=>'error','message'=>'Jalankan migrasi google_place_id_migration.sql sebelum menyimpan Google Place ID.'],409);
    }
    $sets = ['nama_wisata=?','deskripsi=?','domisili=?','id_kategori=?','harga_tiket=?','Maps_Wisata=?'];
    $values = [$name,$description,$region,$cat,$price,$maps];
    $types = 'sssids';
    $optional = [
        'hari_operasional'=>[$days,'s'], 'jam_operasional'=>[$hours,'s'],
        'harga_tiket_weekend'=>[$weekendPrice,'d'], 'harga_parkir'=>[$parkingPrice,'d'],
        'jam_buka'=>[$openTime,'s'], 'jam_tutup'=>[$closeTime,'s'],
        'latitude'=>[$latitude,'d'], 'longitude'=>[$longitude,'d'],
        'google_place_id'=>[$googlePlaceId !== '' ? $googlePlaceId : null,'s']
    ];
    foreach ($optional as $column=>$entry) if (isset($columns[$column])) { $sets[]=$column.'=?'; $values[]=$entry[0]; $types.=$entry[1]; }
    $values[]=$id; $types.='s';
    $stmt = executeDestinationWrite($conn,'UPDATE wisata SET '.implode(',',$sets).' WHERE id_wisata=?',$types,$values);
    $photo=$hasPhotoFile ? uploadPhoto($conn,$id) : $photoLink;
    if($photo){ insertDestinationPhoto($conn,$id,$photo); }
    respond(['status'=>'success','message'=>'Data wisata berhasil diperbarui.']);
 }
 if($method==='DELETE') { $id=trim((string)($_GET['id']??'')); if($id==='') respond(['status'=>'error','message'=>'ID wisata tidak valid.'],400); $stmt=$conn->prepare('DELETE FROM wisata WHERE id_wisata=?'); $stmt->bind_param('s',$id); $stmt->execute(); if(!$stmt->affected_rows) respond(['status'=>'error','message'=>'Data wisata tidak ditemukan.'],404); respond(['status'=>'success','message'=>'Data wisata berhasil dihapus.']); }
 respond(['status'=>'error','message'=>'Metode tidak diizinkan.'],405);
} catch(Throwable $e) {
    if (isset($conn) && $conn instanceof mysqli) {
        try { $conn->rollback(); } catch (Throwable $ignored) {}
    }
    error_log('admin_destinations: '.$e->getMessage());
    $message = strpos($e->getMessage(), 'Kolom harga tiket weekend belum tersedia') !== false
        ? $e->getMessage()
        : 'Terjadi kesalahan saat memproses data wisata: ' . $e->getMessage();
    respond(['status'=>'error','message'=>$message],500);
}
