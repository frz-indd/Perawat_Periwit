<?php
declare(strict_types=1);
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$frontEndPosition = strpos($scriptPath, '/FrontEnd/');
$appBasePath = $frontEndPosition !== false ? substr($scriptPath, 0, $frontEndPosition) : rtrim(dirname(dirname($scriptPath)), '/.');
$pageConfig = [
    'apiDestinationsUrl' => $appBasePath . '/api/admin/destinations',
    'apiCategoriesUrl' => $appBasePath . '/api/admin/categories',
    'apiRegionsUrl' => $appBasePath . '/api/admin/regions',
    'loginUrl' => $appBasePath . '/FrontEnd/auth/login-admin.php',
    'listUrl' => $appBasePath . '/FrontEnd/admin/data-wisata.php',
    'uploadBaseUrl' => $appBasePath . '/',
    'homeUrl' => $appBasePath . '/index.php',
];
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
$destinationId = isset($_GET['id']) && is_string($_GET['id']) && preg_match('/^[A-Za-z0-9_-]{1,16}$/', $_GET['id']) === 1 ? $_GET['id'] : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $destinationId !== '' ? 'Edit' : 'Tambah' ?> Data Wisata | Explore Majaku Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kaushan+Script&family=Poppins:wght@400;500;600;700&family=Frank+Ruhl+Libre:wght@600;700&display=swap" rel="stylesheet">
    <link href="../CSS/admin-data-wisata.css?v=20261201-v21-ticket-detail-align" rel="stylesheet">
</head>
<body class="admin-form-page">
    <header class="form-topbar">
        <a class="form-topbar-brand" href="<?= e($pageConfig['homeUrl']) ?>">Explore Majaku</a>
        <a class="form-topbar-admin" href="admin-resource.php?section=profil" aria-label="Profil Admin">
            <svg width="42" height="42" viewBox="0 0 50 50" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="25" cy="25" r="23.25" stroke="#166C5C" stroke-width="3.5"/><circle cx="25" cy="19.5" r="7.2" stroke="#166C5C" stroke-width="3.5"/><path d="M11.6581 41.8744C11.8349 39.5233 12.7279 37.8651 13.8837 36.6628C15.1698 35.3233 16.8605 34.4744 18.4698 33.9721C18.5489 33.9535 18.6314 33.9559 18.7093 33.9791C18.8889 34.0281 19.0588 34.1075 19.2116 34.214C20.3767 35 22.407 36.0465 25 36.0465C27.593 36.0465 29.6233 35 30.7884 34.214C30.9412 34.1083 31.1111 34.0297 31.2907 33.9814C31.3684 33.9574 31.4509 33.9542 31.5302 33.9721C33.1395 34.4744 34.8302 35.3233 36.1163 36.6628C37.2721 37.8651 38.1628 39.5233 38.3419 41.8744" stroke="#166C5C" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span>Admin 1</span>
        </a>
    </header>
    <main class="admin-form-container">
        <section class="admin-form-card">
            <header class="admin-form-hero">
                <h1 id="formTitle"><?= $destinationId !== '' ? 'Edit Data Wisata' : 'Tambah Data Wisata' ?></h1>
                <p>Lengkapi informasi destinasi wisata dengan detail dan benar.</p>
            </header>
            <div class="admin-form-body">
                <div id="formMessage" class="alert d-none" role="alert"></div>
                <form id="destinationForm" class="admin-destination-form" data-api-url="<?= e($pageConfig['apiDestinationsUrl']) ?>" data-api-method="POST" novalidate>
                    <input id="destinationId" type="hidden" value="<?= e($destinationId) ?>">
                    <div class="admin-form-fields">
                        <div class="admin-field field-name">
                            <label for="destinationName">Nama destinasi wisata<span>*</span></label>
                            <input class="form-control" id="destinationName" name="name" type="text" maxlength="160" placeholder="Masukkan nama destinasi wisata" required>
                            <div class="invalid-feedback">Nama destinasi wisata wajib diisi.</div>
                        </div>
                        <div class="admin-field">
                            <label for="destinationRegion">Wilayah<span>*</span></label>
                            <select class="form-select" id="destinationRegion" name="kabupaten_id" required><option value="">Pilih Wilayah</option></select>
                            <div class="invalid-feedback">Silahkan pilih wilayah terlebih dahulu.</div>
                        </div>
                        <div class="admin-field">
                            <label for="destinationCategory">Kategori<span>*</span></label>
                            <select class="form-select" id="destinationCategory" name="category_id" required><option value="">Pilih Kategori</option></select>
                            <div class="invalid-feedback">Silahkan pilih kategori terlebih dahulu.</div>
                        </div>
                        <div class="admin-field ticket-entry-field">
                            <label>Harga tiket masuk</label>
                            <div class="ticket-entry-inputs">
                                <div><label for="destinationPrice">Weekday</label><div class="input-group"><span class="input-group-text">Rp</span><input class="form-control" id="destinationPrice" name="price" type="number" min="0" step="1" placeholder="Contoh : 15.000"></div><div class="invalid-feedback">Harga tiket masuk tidak valid.</div></div>
                                <div><label for="destinationWeekendPrice">Weekend</label><div class="input-group"><span class="input-group-text">Rp</span><input class="form-control" id="destinationWeekendPrice" name="weekend_price" type="number" min="0" step="1" placeholder="Contoh : 15.000"></div><div class="invalid-feedback">Harga tiket masuk tidak valid.</div></div>
                            </div>
                        </div>
                        <div class="admin-field ticket-parking-field">
                            <label for="destinationParkingPrice">Harga tiket parkir</label>
                            <input class="form-control" id="destinationParkingPrice" name="parking_price" type="number" min="0" step="1" placeholder="Contoh : 5.000">
                            <p class="ticket-parking-note">Berlaku di hari weekday &amp; weekend</p>
                            <div class="invalid-feedback">Harga tiket parkir tidak valid.</div>
                        </div>
                        <div class="admin-field">
                            <label for="destinationDays">Hari operasional</label>
                            <input class="form-control" id="destinationDays" name="operating_days" type="text" maxlength="120" placeholder="Contoh : Senin - Selasa">
                        </div>
                        <div class="admin-field">
                            <label for="destinationHours">Jam operasional</label>
                            <input class="form-control" id="destinationHours" name="operating_hours" type="text" maxlength="120" placeholder="08:00 - 17:00">
                        </div>
                        <div class="admin-field field-description">
                            <label for="destinationDescription">Deskripsi</label>
                            <textarea class="form-control" id="destinationDescription" name="description" maxlength="500" placeholder="Ketik disini....."></textarea>
                            <small class="character-counter"><span id="descriptionCount">0</span>/500</small>
                        </div>
                        <div class="admin-field field-maps">
                            <label for="destinationMaps">Tautan Google Maps/Embed URL<span>*</span></label>
                            <input class="form-control" id="destinationMaps" name="maps_url" type="url" maxlength="2048" placeholder="contoh : https://maps.google.com/..." required>
                            <div class="invalid-feedback">Tautan Google maps wajib diisi.</div>
                        </div>
                        <div class="admin-field field-maps">
                            <label for="destinationGooglePlaceId">Google Place ID (opsional)</label>
                            <input class="form-control" id="destinationGooglePlaceId" name="google_place_id" type="text" maxlength="255" autocomplete="off" placeholder="Contoh: ChIJ...">
                            <small class="form-text text-muted">Digunakan untuk mengambil rating dan sampel ulasan Google Maps.</small>
                            <div class="invalid-feedback">Google Place ID hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.</div>
                        </div>
                    </div>
                    <aside class="admin-upload-column">
                        <div class="admin-field upload-field">
                            <label for="destinationImage">Foto destinasi<span>*</span></label>
                            <input class="visually-hidden" id="destinationImage" name="image" type="file" accept="image/jpeg,image/png">
                            <label class="admin-upload-zone" id="uploadZone" for="destinationImage" tabindex="0">
                                <img class="admin-upload-preview d-none" id="imagePreview" alt="Pratinjau foto wisata">
                                <span class="admin-upload-empty" id="uploadEmpty">
                                    <span class="upload-placeholder-panel">
                                        <svg class="upload-picture-icon" viewBox="0 0 120 100" aria-hidden="true"><rect x="7" y="5" width="93" height="82" rx="13" fill="#176f60"/><circle cx="34" cy="31" r="10" fill="#d8eeea"/><path d="M17 72 33 55l18 13 22-25 16 15v20H17z" fill="#d8eeea"/><circle cx="91" cy="77" r="24" fill="#176f60"/><path d="M91 65v24M79 77h24" stroke="white" stroke-width="4" stroke-linecap="round"/></svg>
                                        <span>Format: JPG/PNG, maksimal 10MB</span>
                                    </span>
                                    <strong class="admin-upload-prompt" id="uploadPrompt">Unggah Foto Destinasi</strong>
                                    <span class="admin-upload-subtitle">Drag &amp; drop gambar disini atau</span>
                                    <span class="admin-upload-pick"><i class="bi bi-folder2-open"></i> Pilih File</span>
                                    <span class="admin-upload-filename" id="imageFilename"></span>
                                </span>
                            </label>
                            <label for="destinationImageUrl" class="mt-3">Atau tautan foto Google</label>
                            <input class="form-control" id="destinationImageUrl" type="url" maxlength="2048" placeholder="Tempel tautan berbagi Google Drive">
                            <small class="form-text text-muted">Drive: ubah akses file menjadi “Siapa saja yang memiliki link”. Photos: gunakan URL gambar langsung (lh*.googleusercontent.com), bukan link album.</small>
                            <div class="invalid-feedback upload-feedback" id="imageFeedback">Pilih file JPG/PNG atau masukkan tautan foto Google yang valid.</div>
                        </div>
                        <div class="admin-field coordinate-field">
                            <label for="destinationLongitude">Longtitude<span>*</span></label>
                            <input class="form-control" id="destinationLongitude" name="longitude" type="number" min="-180" max="180" step="any" placeholder="Masukkan Koordinat Contoh : 108.351890" required>
                            <div class="invalid-feedback">Longtitude wajib diisi.</div>
                        </div>
                        <div class="admin-field coordinate-field">
                            <label for="destinationLatitude">Latitude<span>*</span></label>
                            <input class="form-control" id="destinationLatitude" name="latitude" type="number" min="-90" max="90" step="any" placeholder="Masukkan Koordinat Contoh : -6.834210" required>
                            <div class="invalid-feedback">Latitude wajib diisi.</div>
                        </div>
                    </aside>
                    <div class="admin-form-actions">
                        <a class="btn admin-cancel-button" href="<?= e($pageConfig['listUrl']) ?>"><i class="bi bi-x-lg"></i> Batal</a>
                        <button class="btn admin-save-button" id="saveDestinationButton" type="submit"><i class="bi bi-floppy"></i><span><?= $destinationId !== '' ? 'Simpan perubahan' : 'Simpan data' ?></span></button>
                    </div>
                </form>
            </div>
        </section>
    </main>
    <div class="wisata-popup-backdrop" id="wisataPopup" role="dialog" aria-modal="true" aria-labelledby="wisataPopupTitle" aria-hidden="true">
        <div class="wisata-popup"><div class="wisata-popup-icon" id="wisataPopupIcon" aria-hidden="true">×</div><h2 class="wisata-popup-title" id="wisataPopupTitle">Gagal di Simpan !</h2><p class="wisata-popup-description" id="wisataPopupText">Wisata gagal ditambahkan ke daftar data wisata. Silahkan coba kembali</p><div class="wisata-popup-actions"><button class="wisata-popup-button" type="button" id="wisataPopupPrimary">Coba Lagi</button></div></div>
    </div>
    <script>window.adminWisataConfig = <?= json_encode($pageConfig, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
    <script src="../Js/admin-form-wisata.js?v=20261207-google-place-id-1"></script>
    <script src="../Js/admin-username.js?v=20261207-profile-photo-topbar"></script>
<script src="../Js/server-health.js?v=20261204-server-health"></script>
    <?php $chatWidgetRole = 'admin'; require __DIR__ . '/../chat-widget.php'; ?>
</body>
</html>
