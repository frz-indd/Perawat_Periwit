<?php
session_start();

$isLoggedIn = isset($_SESSION["id_user"]);

require_once __DIR__ . "/Backend/database/koneksi.php";
require_once __DIR__ . "/Backend/database/wisata_repository.php";
require_once __DIR__ . "/FrontEnd/pages/navbar-profile-session.php";

// Ambil foto terbaru dari database agar navbar beranda langsung mengikuti profil user.
if ($isLoggedIn && isset($conn) && $conn instanceof mysqli) {
    $userIdNavbar = filter_var($_SESSION["id_user"], FILTER_VALIDATE_INT);
    if ($userIdNavbar !== false && $userIdNavbar > 0) {
        foreach (["user", "users", "pengguna"] as $tableNavbar) {
            foreach (["foto_profil", "foto", "avatar"] as $columnNavbar) {
                try {
                    $stmtNavbar = $conn->prepare("SELECT `$columnNavbar` AS foto FROM `$tableNavbar` WHERE Id_user = ? LIMIT 1");
                    if (!$stmtNavbar) {
                        continue;
                    }
                    $stmtNavbar->bind_param("i", $userIdNavbar);
                    $stmtNavbar->execute();
                    $rowNavbar = $stmtNavbar->get_result()->fetch_assoc();
                    $stmtNavbar->close();
                    if (!empty($rowNavbar["foto"])) {
                        $_SESSION["foto_profil"] = trim((string) $rowNavbar["foto"]);
                        break 2;
                    }
                } catch (Throwable $errorNavbar) {
                    continue;
                }
            }
        }
    }
}

$wisata = $conn !== null ? fetchTourismRows($conn) : [];
$destinasiUtama = array_slice($wisata, 0, 4);
$destinasiLain = array_slice($wisata, 4, 4);
$destinasiPilihan = array_slice($wisata, 0, 5);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Beranda | Explore Majaku</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Fragment+Mono:ital@0;1&family=Frank+Ruhl+Libre:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Kaushan+Script&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- CSS Beranda -->
    <link rel="stylesheet" href="FrontEnd/CSS/style.css?v=home-cards-glow-2">
    <link rel="stylesheet" href="FrontEnd/CSS/theme.css?v=public-light-glow-2">
    <link rel="stylesheet" href="FrontEnd/CSS/navbar-common.css?v=category-light-glow-1">
    <link rel="stylesheet" href="FrontEnd/CSS/navbar-common.css?v=category-light-glow-1">
    <link rel="stylesheet" href="FrontEnd/CSS/home-refresh.css?v=light-home-contrast-1">
</head>

<body class="home-page site-navbar-page">

    <!-- HEADER -->
    <header class="ep-navbar site-navbar">
        <div class="ep-navbar__inner">
            <a class="ep-logo" href="index.php">Explore Majaku</a>
            <nav class="ep-menu" aria-label="Menu utama">
                <a class="ep-menu__beranda" href="index.php" aria-current="page">Beranda</a>
                <details name="site-category-menu" class="category-dropdown ep-menu__kategori">
                    <summary>
                        <span>Kategori</span>
                        <span class="ep-menu__panah" aria-hidden="true"></span>
                    </summary>
                    <div class="category-menu">
                        <a href="FrontEnd/pages/kategori.php?kategori=alam">Wisata Alam &amp; pegunungan</a>
                        <a href="FrontEnd/pages/kategori.php?kategori=air-curug">Wisata Air &amp; Curug</a>
                        <a href="FrontEnd/pages/kategori.php?kategori=buatan-kuliner">Wisata Buatan &amp; Kuliner</a>
                        <a href="FrontEnd/pages/kategori.php?kategori=sejarah-budaya">Wisata Sejarah &amp; Budaya</a>
                    </div>
                </details>
                <a class="ep-menu__tentang" href="FrontEnd/pages/tentang.php">Tentang</a>
            </nav>
            <div class="ep-aksi">
                <a class="ep-ikon ep-ikon--profil<?= $isLoggedIn ? fotoNavbarClass() : '' ?>" href="FrontEnd/pages/profil.php" aria-label="Profil">
                    <svg viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="20" cy="20" r="18.2"/>
                        <circle cx="20" cy="16.2" r="5.8"/>
                        <path d="M9 33.5C9.7 29.2 12.2 26 15.2 25.2C17 26.6 23 26.6 24.8 25.2C27.8 26 30.3 29.2 31 33.5"/>
                    </svg>
                    <?php if ($isLoggedIn): ?>
                        <?= fotoNavbarMarkup() ?>
                    <?php endif; ?>
                </a>
                <?php if (!$isLoggedIn): ?>
                    <a class="login-button home-login-link" href="FrontEnd/auth/Login.php">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </header>


    <!-- HERO -->
    <section class="hero">

        <div class="hero-overlay"></div>

        <div class="hero-content">

            <h1>Mau Liburan Ke mana?</h1>

            <p>
                Temukan destinasi wisata terbaik di majalengka &amp; Kuningan
            </p>

            <div class="hero-search-row">
            <form class="search-box" action="search" method="GET" id="searchForm" novalidate>

                <input
                    type="text"
                    name="q"
                    id="searchInput"
                    placeholder="Cari destinasi,kata kunci atau lokasi"
                    aria-label="Cari destinasi wisata"
                    autocomplete="off"
                >
            </form>
            <a class="home-filter-button" id="homeFilterButton" href="search" aria-label="Buka filter pencarian" title="Filter pencarian">
                <svg class="filter-lines-icon" width="70" height="66" viewBox="0 0 70 66" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                    <rect width="70" height="66" rx="20" fill="#D9D9D9"/>
                    <path d="M21.2692 28.0476H49.7308V30.9047H21.2692V28.0476ZM27.6731 37.0953H43.3269V39.9524H27.6731V37.0953ZM31.9423 46.1429H39.0577V49H31.9423V46.1429ZM17 19H54V21.8571H17V19Z" fill="#166C5C"/>
                </svg>
            </a>
            </div>
            <p class="home-search-validation" id="searchValidation" role="alert" hidden>
                <i class="bi bi-exclamation-circle"></i> Masukkan Minimal 2 Karakter
            </p>
        </div>
    </section>

    <script>
        const homeSearchForm = document.getElementById('searchForm');
        const homeSearchInput = document.getElementById('searchInput');
        const homeSearchValidation = document.getElementById('searchValidation');
        homeSearchForm.addEventListener('submit', function (event) {
            if (Array.from(homeSearchInput.value.trim()).length < 2) {
                event.preventDefault();
                homeSearchValidation.hidden = false;
                homeSearchInput.setAttribute('aria-invalid', 'true');
                homeSearchInput.focus();
            }
        });
        homeSearchInput.addEventListener('input', function () {
            if (Array.from(this.value.trim()).length >= 2) {
                homeSearchValidation.hidden = true;
                this.setAttribute('aria-invalid', 'false');
            }
        });
        document.getElementById('homeFilterButton').addEventListener('click', function (event) {
            event.preventDefault();
            const keyword = homeSearchInput.value.trim();
            const params = new URLSearchParams();
            if (Array.from(keyword).length >= 2) params.set('q', keyword);
            params.set('filter', 'open');
            window.location.href = 'search?' + params.toString();
        });
    </script>

    <?php if ($destinasiPilihan !== []): ?>
    <section class="home-carousel" aria-label="Destinasi pilihan">
        <div class="home-carousel__heading">
            <div>
                <span class="home-carousel__eyebrow">Jelajahi Majalengka &amp; Kuningan</span>
                <h2>Destinasi pilihan</h2>
            </div>
        </div>
        <div class="home-carousel__viewport" data-carousel aria-roledescription="carousel" aria-label="Destinasi wisata unggulan">
            <?php foreach ($destinasiPilihan as $index => $destination): ?>
                <article class="home-carousel__slide" data-carousel-slide aria-roledescription="slide" aria-label="<?= $index + 1; ?> dari <?= count($destinasiPilihan); ?>"<?= $index === 0 ? '' : ' hidden'; ?>>
                    <img
                        src="<?= htmlspecialchars($destination['gambar'] ?? 'FrontEnd/assets/images/img.png', ENT_QUOTES, 'UTF-8'); ?>"
                        alt=""
                        loading="<?= $index === 0 ? 'eager' : 'lazy'; ?>"
                    >
                    <div class="home-carousel__shade"></div>
                    <div class="home-carousel__copy">
                        <p class="home-carousel__location">
                            <i class="bi bi-geo-alt" aria-hidden="true"></i>
                            <?= htmlspecialchars($destination['wilayah'], ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                        <h3><?= htmlspecialchars($destination['nama_wisata'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p class="home-carousel__rating">
                            <?php if ($destination['rating'] !== null): ?>
                                <span aria-label="Rating"><?= number_format($destination['rating'], 1, ',', '.'); ?> / 5 ★</span>
                                · <?= (int) $destination['jumlah_ulasan']; ?> ulasan
                            <?php else: ?>
                                Belum ada ulasan
                            <?php endif; ?>
                        </p>
                        <a class="home-carousel__link" href="FrontEnd/pages/detail-wisata.php?id=<?= rawurlencode($destination['id_wisata']); ?>">
                            Lihat destinasi <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if (count($destinasiPilihan) > 1): ?>
            <div class="home-carousel__dots" aria-label="Pilih destinasi unggulan">
                <?php foreach ($destinasiPilihan as $index => $destination): ?>
                    <button
                        class="home-carousel__dot"
                        type="button"
                        data-carousel-indicator="<?= $index; ?>"
                        aria-label="Tampilkan <?= htmlspecialchars($destination['nama_wisata'], ENT_QUOTES, 'UTF-8'); ?>"
                        aria-current="<?= $index === 0 ? 'true' : 'false'; ?>"
                    ></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <!-- KONTEN UTAMA -->
    <main class="main-content">

        <!-- DESTINASI UTAMA -->
        <section class="destination-section">

            <h2>Rekomendasi Untuk kamu</h2>

            <div class="destination-grid">
                <?php foreach ($destinasiUtama as $destination): ?>
                    <a href="FrontEnd/pages/detail-wisata.php?id=<?= rawurlencode($destination['id_wisata']); ?>" class="destination-card">
                        <img src="<?= htmlspecialchars($destination['gambar'] ?? 'FrontEnd/assets/images/img.png', ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($destination['nama_wisata'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
                        <div class="card-content">
                            <h3><?= htmlspecialchars($destination['nama_wisata'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <div class="rating">
                                <?php if ($destination['rating'] !== null): ?>
                                    <span class="stars">★ <?= number_format($destination['rating'], 1, ',', '.'); ?>/5</span>
                                    <span class="review">(<?= (int) $destination['jumlah_ulasan']; ?> ulasan)</span>
                                <?php else: ?>
                                    <span class="review">Belum ada ulasan</span>
                                <?php endif; ?>
                            </div>
                            <div class="location">
                                <svg class="map-pin-icon" viewBox="0 0 40 44" aria-hidden="true">
                                    <ellipse class="map-pin-ground" cx="20" cy="37" rx="14" ry="5"></ellipse>
                                    <path class="map-pin-ground-right" d="M20 32a14 5 0 0 1 0 10z"></path>
                                    <path class="map-pin-body" d="M20 3C13.4 3 9 7.9 9 13.8c0 7.2 8.6 14.6 11 19.2 2.4-4.6 11-12 11-19.2C31 7.9 26.6 3 20 3z"></path>
                                    <circle class="map-pin-hole" cx="20" cy="13.5" r="4.8"></circle>
                                </svg>
                                <span><?= htmlspecialchars($destination['wilayah'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <span
                                class="distance"
                                data-latitude="<?= htmlspecialchars((string) ($destination['latitude'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                data-longitude="<?= htmlspecialchars((string) ($destination['longitude'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                            >
                                Menghitung jarak...
                            </span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>


        <!-- DESTINASI LAINNYA -->
        <section class="destination-section nearby-section">

            <h2>Wisata Terdekat dari lokasi mu</h2>

            <div class="destination-grid">
                <?php foreach ($destinasiLain as $destination): ?>
                    <a href="FrontEnd/pages/detail-wisata.php?id=<?= rawurlencode($destination['id_wisata']); ?>" class="destination-card">
                        <img src="<?= htmlspecialchars($destination['gambar'] ?? 'FrontEnd/assets/images/img.png', ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($destination['nama_wisata'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
                        <div class="card-content">
                            <h3><?= htmlspecialchars($destination['nama_wisata'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <div class="rating">
                                <?php if ($destination['rating'] !== null): ?>
                                    <span class="stars">★ <?= number_format($destination['rating'], 1, ',', '.'); ?>/5</span>
                                    <span class="review">(<?= (int) $destination['jumlah_ulasan']; ?> ulasan)</span>
                                <?php else: ?>
                                    <span class="review">Belum ada ulasan</span>
                                <?php endif; ?>
                            </div>
                            <div class="location">
                                <svg class="map-pin-icon" viewBox="0 0 40 44" aria-hidden="true">
                                    <ellipse class="map-pin-ground" cx="20" cy="37" rx="14" ry="5"></ellipse>
                                    <path class="map-pin-ground-right" d="M20 32a14 5 0 0 1 0 10z"></path>
                                    <path class="map-pin-body" d="M20 3C13.4 3 9 7.9 9 13.8c0 7.2 8.6 14.6 11 19.2 2.4-4.6 11-12 11-19.2C31 7.9 26.6 3 20 3z"></path>
                                    <circle class="map-pin-hole" cx="20" cy="13.5" r="4.8"></circle>
                                </svg>
                                <span><?= htmlspecialchars($destination['wilayah'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <span
                                class="distance"
                                data-latitude="<?= htmlspecialchars((string) ($destination['latitude'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                data-longitude="<?= htmlspecialchars((string) ($destination['longitude'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                            >
                                Menghitung jarak...
                            </span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

    </main>

    <!-- PERHITUNGAN JARAK DESTINASI -->
    <script>
        const distanceElements = Array.from(
            document.querySelectorAll('.distance[data-latitude][data-longitude]')
        );
        const destinationsWithCoordinates = distanceElements
            .map(element => ({
                element,
                latitude: Number(element.dataset.latitude),
                longitude: Number(element.dataset.longitude)
            }))
            .filter(destination =>
                elementHasCoordinates(destination.element) &&
                Number.isFinite(destination.latitude) &&
                destination.latitude >= -90 && destination.latitude <= 90 &&
                Number.isFinite(destination.longitude) &&
                destination.longitude >= -180 && destination.longitude <= 180
            );

        distanceElements.forEach(element => {
            if (!destinationsWithCoordinates.some(destination => destination.element === element)) {
                element.textContent = 'Jarak tidak tersedia';
            }
        });

        function elementHasCoordinates(element) {
            return element.dataset.latitude.trim() !== '' &&
                element.dataset.longitude.trim() !== '';
        }

        if (destinationsWithCoordinates.length > 0) {
            const setDistanceMessage = message => {
                destinationsWithCoordinates.forEach(({ element }) => {
                    element.textContent = message;
                });
            };

            if (!window.isSecureContext) {
                setDistanceMessage('Lokasi memerlukan koneksi HTTPS');
                console.warn('[Jarak wisata] Halaman bukan secure context.');
            } else if (!navigator.geolocation) {
                setDistanceMessage('Browser tidak mendukung lokasi');
                console.warn('[Jarak wisata] Geolocation API tidak tersedia.');
            } else {
                navigator.geolocation.getCurrentPosition(
                    position => {
                        const userLatitude = Number(position.coords.latitude);
                        const userLongitude = Number(position.coords.longitude);
                        if (!Number.isFinite(userLatitude) || !Number.isFinite(userLongitude)) {
                            setDistanceMessage('Koordinat perangkat tidak valid');
                            return;
                        }

                        const toRadians = degrees => degrees * Math.PI / 180;
                        const originLatitude = toRadians(userLatitude);
                        const originLongitude = toRadians(userLongitude);

                        destinationsWithCoordinates.forEach(destination => {
                            const latitudeDifference =
                                toRadians(destination.latitude) - originLatitude;
                            const longitudeDifference =
                                toRadians(destination.longitude) - originLongitude;
                            const haversine =
                                Math.sin(latitudeDifference / 2) ** 2 +
                                Math.cos(originLatitude) *
                                Math.cos(toRadians(destination.latitude)) *
                                Math.sin(longitudeDifference / 2) ** 2;
                            const safeHaversine = Math.min(1, Math.max(0, haversine));
                            const distance = 6371 * 2 * Math.atan2(
                                Math.sqrt(safeHaversine),
                                Math.sqrt(1 - safeHaversine)
                            );

                            destination.element.textContent = `${distance.toFixed(2)} KM`;
                        });
                    },
                    error => {
                        let message = 'Lokasi perangkat tidak ditemukan';
                        if (error && error.code === 1) {
                            message = 'Izin lokasi diblokir';
                        } else if (error && error.code === 2) {
                            message = 'Lokasi perangkat tidak tersedia';
                        } else if (error && error.code === 3) {
                            message = 'Waktu mencari lokasi habis';
                        }
                        console.warn('[Jarak wisata] Gagal mengambil lokasi:', {
                            code: error ? error.code : 'unknown',
                            message: error ? error.message : 'Tidak ada detail error'
                        });
                        setDistanceMessage(message);
                    },
                    {
                        enableHighAccuracy: false,
                        maximumAge: 120000,
                        timeout: 20000
                    }
                );
            }
        }
    </script>

<script src="FrontEnd/Js/home-carousel.js?v=dark-home-1"></script>
<script src="FrontEnd/Js/api-endpoint-labels.js?v=popup-removed-20261130"></script>
<script src="FrontEnd/Js/server-health.js?v=20261204-server-health"></script>
</body>
</html>