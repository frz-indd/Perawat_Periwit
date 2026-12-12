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
$userPreference = null;
$preferenceCategories = [];
$preferenceStorageReady = false;
$preferenceSetupWarning = "";
$isNewRegistration = false;

if ($isLoggedIn && $conn instanceof mysqli) {
    $userIdPreference = filter_var($_SESSION["id_user"] ?? null, FILTER_VALIDATE_INT);
    if ($userIdPreference === false || $userIdPreference === null || $userIdPreference < 1) {
        throw new RuntimeException("ID pengguna pada sesi tidak valid untuk membaca preferensi.");
    }

    $preferenceTable = $conn->query(
        "SELECT 1
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name = 'user_preference'
         LIMIT 1"
    );
    $preferenceStorageReady = $preferenceTable->num_rows === 1;

    if ($preferenceStorageReady) {
        $preferenceStatement = $conn->prepare(
            "SELECT preferred_category_id, travel_purpose
             FROM user_preference
             WHERE Id_user = ?
             LIMIT 1"
        );
        $preferenceStatement->bind_param("i", $userIdPreference);
        $preferenceStatement->execute();
        $preferenceStatement->bind_result($preferredCategoryId, $travelPurpose);
        if ($preferenceStatement->fetch()) {
            $userPreference = [
                "preferred_category_id" => (int) $preferredCategoryId,
                "travel_purpose" => $travelPurpose
            ];
        }
        $preferenceStatement->close();
    }

    $onboardingTable = $conn->query(
        "SELECT 1
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name = 'user_onboarding'
         LIMIT 1"
    );

    if ($onboardingTable->num_rows === 1) {
        $onboardingStatement = $conn->prepare(
            "SELECT completed
             FROM user_onboarding
             WHERE Id_user = ?
             LIMIT 1"
        );
        $onboardingStatement->bind_param("i", $userIdPreference);
        $onboardingStatement->execute();
        $onboardingStatement->bind_result($onboardingCompleted);
        $isNewRegistration = $onboardingStatement->fetch() && (int) $onboardingCompleted === 0;
        $onboardingStatement->close();
    }

    if ($isNewRegistration) {
        if (!$preferenceStorageReady) {
            $preferenceSetupWarning = "Pertanyaan preferensi belum dapat ditampilkan. Jalankan migrasi preferensi pengguna terlebih dahulu.";
        } else {
            $preferenceCategories = fetchActiveCategories($conn);
            if ($preferenceCategories === []) {
                $preferenceSetupWarning = "Belum ada kategori wisata aktif untuk mengatur preferensi.";
            }
        }
    }
}

$recommendedDestinations = $userPreference !== null && $conn instanceof mysqli
    ? fetchTourismRows($conn, ["id_kategori" => $userPreference["preferred_category_id"]])
    : $wisata;
$destinasiUtama = array_slice($recommendedDestinations, 0, 4);
$destinasiLain = array_slice($wisata, 4, 4);
$destinasiPilihan = $wisata;
$showPreferenceModal = $isNewRegistration &&
    $preferenceStorageReady &&
    $userPreference === null &&
    $preferenceCategories !== [];

if ($showPreferenceModal) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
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
    <script src="FrontEnd/Js/site-theme.js?v=theme-mode-1"></script>
    <link rel="stylesheet" href="FrontEnd/CSS/style.css?v=home-cards-glow-2">
    <link rel="stylesheet" href="FrontEnd/CSS/theme.css?v=mobile-responsive-all-1">
    <link rel="stylesheet" href="FrontEnd/CSS/navbar-common.css?v=mobile-responsive-all-1">
    <link rel="stylesheet" href="FrontEnd/CSS/home-refresh.css?v=home-preference-5step-1">
    <link rel="stylesheet" href="FrontEnd/CSS/site-theme.css?v=liquid-glass-theme-7">
</head>

<body class="home-page site-navbar-page<?= $showPreferenceModal ? ' has-preference-modal' : ''; ?>">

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
        <?php if ($destinasiPilihan !== []): ?>
        <section class="home-carousel" aria-label="Destinasi pilihan">
            <div class="home-carousel__viewport" data-carousel aria-roledescription="carousel" aria-label="Destinasi wisata unggulan">
                <?php foreach ($destinasiPilihan as $index => $destination): ?>
                    <article class="home-carousel__slide" data-carousel-slide aria-roledescription="slide" aria-label="<?= $index + 1; ?> dari <?= count($destinasiPilihan); ?>"<?= $index === 0 ? '' : ' hidden'; ?>>
                        <img
                            src="<?= htmlspecialchars(destinationPhotoSource((string) ($destination['gambar'] ?? 'FrontEnd/assets/images/img.png')), ENT_QUOTES, 'UTF-8'); ?>"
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
        </section>
        <?php else: ?>
            <div class="hero-overlay"></div>
        <?php endif; ?>

        <div class="hero-content">

            <h1>Mau Liburan Ke mana?</h1>

            <p>
                Temukan destinasi wisata terbaik di majalengka &amp; Kuningan
            </p>

            <div class="hero-search-row">
                <div class="home-search-autocomplete" id="homeSearchAutocomplete">
                    <form class="search-box" action="search" method="GET" id="searchForm" novalidate>
                        <input
                            type="text"
                            name="q"
                            id="searchInput"
                            placeholder="Cari destinasi,kata kunci atau lokasi"
                            aria-label="Cari destinasi wisata"
                            autocomplete="off"
                            aria-autocomplete="list"
                            aria-controls="homeSearchSuggestions"
                            aria-expanded="false"
                        >
                        <button type="submit" aria-label="Cari">
                            <svg class="search-box__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M19.5 14.2A8.5 8.5 0 1 0 16.2 17.5L21 22" />
                            </svg>
                        </button>
                    </form>
                    <div class="home-search-suggestions" id="homeSearchSuggestions" role="listbox" aria-label="Saran destinasi wisata" hidden></div>
                </div>
            </div>
            <p class="home-search-validation" id="searchValidation" role="alert" hidden>
                <i class="bi bi-exclamation-circle"></i> Masukkan Minimal 2 Karakter
            </p>
        </div>
    </section>

    <?php if ($preferenceSetupWarning !== ""): ?>
        <p class="home-preference-setup-warning" role="alert">
            <?= htmlspecialchars($preferenceSetupWarning, ENT_QUOTES, "UTF-8"); ?>
        </p>
    <?php endif; ?>

    <?php if ($showPreferenceModal): ?>
        <div
            class="home-preference-modal"
            id="homePreferenceModal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="homePreferenceTitle"
        >
            <section class="home-preference-dialog" tabindex="-1">
                <p class="home-preference-eyebrow">PERSONALISASI REKOMENDASI</p>
                <h2 id="homePreferenceTitle">Kenali gaya liburanmu</h2>
                <p class="home-preference-intro">Jawab lima pertanyaan singkat agar rekomendasi wisata lebih sesuai untukmu.</p>

                <div class="home-preference-progress">
                    <p id="homePreferenceProgressLabel" aria-live="polite">Pertanyaan 1 dari 5</p>
                    <div class="home-preference-progress__track" aria-hidden="true">
                        <span id="homePreferenceProgressBar" style="width: 20%"></span>
                    </div>
                </div>

                <form id="homePreferenceForm" data-api-url="Backend/api/save_user_preference.php"
                      data-user-id="<?= (int) $userIdPreference; ?>" novalidate>
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8"); ?>"
                    >
                    <fieldset class="home-preference-step" data-preference-step="0">
                        <legend>1. Kamu suka wisata seperti apa?</legend>
                        <p class="home-preference-hint">Pilih jenis wisata yang paling ingin kamu kunjungi.</p>
                        <div class="home-preference-options" role="radiogroup" aria-label="Jenis wisata yang disukai">
                            <?php foreach ($preferenceCategories as $preferenceCategory): ?>
                                <label class="home-preference-option">
                                    <input
                                        type="radio"
                                        name="preferred_category_id"
                                        value="<?= (int) $preferenceCategory["Id_kategori"]; ?>"
                                        required
                                    >
                                    <span><?= htmlspecialchars($preferenceCategory["nama_kategori"], ENT_QUOTES, "UTF-8"); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="home-preference-error" data-preference-error role="alert" hidden>Pilih jenis wisata yang kamu sukai.</p>
                    </fieldset>

                    <fieldset class="home-preference-step" data-preference-step="1" hidden>
                        <legend>2. Kamu berwisata untuk apa?</legend>
                        <p class="home-preference-hint">Pilih tujuan perjalananmu.</p>
                        <div class="home-preference-options" role="radiogroup" aria-label="Tujuan perjalanan">
                            <label class="home-preference-option">
                                <input type="radio" name="travel_purpose" value="family" required>
                                <span>Bersama keluarga</span>
                            </label>
                            <label class="home-preference-option">
                                <input type="radio" name="travel_purpose" value="friends" required>
                                <span>Bersama teman</span>
                            </label>
                            <label class="home-preference-option">
                                <input type="radio" name="travel_purpose" value="self_healing" required>
                                <span>Self-healing</span>
                            </label>
                        </div>
                        <p class="home-preference-error" data-preference-error role="alert" hidden>Pilih tujuan perjalananmu.</p>
                    </fieldset>

                    <fieldset class="home-preference-step" data-preference-step="2" hidden>
                        <legend>3. Berapa kisaran bujet tiket per orang?</legend>
                        <p class="home-preference-hint">Pilih perkiraan harga tiket yang nyaman untukmu.</p>
                        <div class="home-preference-options" role="radiogroup" aria-label="Kisaran bujet tiket">
                            <label class="home-preference-option">
                                <input type="radio" name="budget_range" value="under_25000" required>
                                <span>Di bawah Rp25.000</span>
                            </label>
                            <label class="home-preference-option">
                                <input type="radio" name="budget_range" value="25000_50000" required>
                                <span>Rp25.000–Rp50.000</span>
                            </label>
                            <label class="home-preference-option">
                                <input type="radio" name="budget_range" value="50000_100000" required>
                                <span>Rp50.000–Rp100.000</span>
                            </label>
                            <label class="home-preference-option">
                                <input type="radio" name="budget_range" value="above_100000" required>
                                <span>Di atas Rp100.000</span>
                            </label>
                        </div>
                        <p class="home-preference-error" data-preference-error role="alert" hidden>Pilih kisaran bujet tiketmu.</p>
                    </fieldset>

                    <fieldset class="home-preference-step" data-preference-step="3" hidden>
                        <legend>4. Aktivitas apa yang paling kamu suka?</legend>
                        <p class="home-preference-hint">Pilih aktivitas yang paling menarik untukmu.</p>
                        <div class="home-preference-options" role="radiogroup" aria-label="Aktivitas favorit">
                            <label class="home-preference-option">
                                <input type="radio" name="favorite_activity" value="scenery" required>
                                <span>Menikmati pemandangan</span>
                            </label>
                            <label class="home-preference-option">
                                <input type="radio" name="favorite_activity" value="water" required>
                                <span>Bermain air</span>
                            </label>
                            <label class="home-preference-option">
                                <input type="radio" name="favorite_activity" value="culinary" required>
                                <span>Berburu kuliner</span>
                            </label>
                            <label class="home-preference-option">
                                <input type="radio" name="favorite_activity" value="culture" required>
                                <span>Belajar sejarah dan budaya</span>
                            </label>
                            <label class="home-preference-option">
                                <input type="radio" name="favorite_activity" value="adventure" required>
                                <span>Aktivitas petualangan</span>
                            </label>
                        </div>
                        <p class="home-preference-error" data-preference-error role="alert" hidden>Pilih aktivitas favoritmu.</p>
                    </fieldset>

                    <fieldset class="home-preference-step" data-preference-step="4" hidden>
                        <legend>5. Berapa lama biasanya kamu berwisata?</legend>
                        <p class="home-preference-hint">Pilih durasi perjalanan yang paling sering kamu inginkan.</p>
                        <div class="home-preference-options" role="radiogroup" aria-label="Durasi wisata">
                            <label class="home-preference-option">
                                <input type="radio" name="trip_duration" value="half_day" required>
                                <span>Setengah hari</span>
                            </label>
                            <label class="home-preference-option">
                                <input type="radio" name="trip_duration" value="full_day" required>
                                <span>Seharian</span>
                            </label>
                            <label class="home-preference-option">
                                <input type="radio" name="trip_duration" value="overnight" required>
                                <span>Menginap</span>
                            </label>
                        </div>
                        <p class="home-preference-error" data-preference-error role="alert" hidden>Pilih durasi wisatamu.</p>
                    </fieldset>

                    <p class="home-preference-message" id="homePreferenceMessage" role="alert" hidden></p>
                    <div class="home-preference-actions">
                        <button type="button" class="home-preference-button home-preference-button--back" id="homePreferenceBack" hidden>Kembali</button>
                        <button type="button" class="home-preference-button home-preference-button--next" id="homePreferenceNext">Selanjutnya</button>
                        <button type="submit" class="home-preference-button home-preference-button--next" id="homePreferenceSubmit" hidden>Simpan preferensi</button>
                    </div>
                </form>
            </section>
        </div>
    <?php endif; ?>

    <script>
        const homeSearchForm = document.getElementById('searchForm');
        const homeSearchInput = document.getElementById('searchInput');
        const homeSearchValidation = document.getElementById('searchValidation');
        const homeSearchAutocomplete = document.getElementById('homeSearchAutocomplete');
        const homeSearchSuggestions = document.getElementById('homeSearchSuggestions');
        const homeSearchDestinations = <?= json_encode(
            array_column($wisata, 'nama_wisata'),
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
        ) ?>;

        function closeHomeSearchSuggestions() {
            homeSearchSuggestions.replaceChildren();
            homeSearchSuggestions.hidden = true;
            homeSearchInput.setAttribute('aria-expanded', 'false');
        }

        function updateHomeSearchSuggestions() {
            const query = homeSearchInput.value.trim().toLocaleLowerCase('id-ID');
            if (Array.from(query).length < 2) {
                closeHomeSearchSuggestions();
                return;
            }

            const matches = homeSearchDestinations
                .filter(name => name.toLocaleLowerCase('id-ID').startsWith(query))
                .slice(0, 8);

            homeSearchSuggestions.replaceChildren();
            matches.forEach(name => {
                const option = document.createElement('button');
                option.type = 'button';
                option.className = 'home-search-suggestion';
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', 'false');
                option.textContent = name;
                option.addEventListener('click', () => {
                    homeSearchInput.value = name;
                    closeHomeSearchSuggestions();
                    homeSearchForm.requestSubmit();
                });
                homeSearchSuggestions.append(option);
            });

            homeSearchSuggestions.hidden = matches.length === 0;
            homeSearchInput.setAttribute('aria-expanded', String(matches.length > 0));
        }

        homeSearchForm.addEventListener('submit', function (event) {
            if (Array.from(homeSearchInput.value.trim()).length < 2) {
                event.preventDefault();
                homeSearchValidation.hidden = false;
                homeSearchInput.setAttribute('aria-invalid', 'true');
                homeSearchInput.focus();
                return;
            }
            closeHomeSearchSuggestions();
        });
        homeSearchInput.addEventListener('input', function () {
            if (Array.from(this.value.trim()).length >= 2) {
                homeSearchValidation.hidden = true;
                this.setAttribute('aria-invalid', 'false');
            }
            updateHomeSearchSuggestions();
        });
        homeSearchInput.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' && !homeSearchSuggestions.hidden) {
                const firstOption = homeSearchSuggestions.querySelector('[role="option"]');
                if (firstOption) {
                    event.preventDefault();
                    firstOption.focus();
                }
            } else if (event.key === 'Escape') {
                closeHomeSearchSuggestions();
            }
        });
        homeSearchSuggestions.addEventListener('keydown', function (event) {
            const options = Array.from(homeSearchSuggestions.querySelectorAll('[role="option"]'));
            const currentIndex = options.indexOf(document.activeElement);
            if (event.key === 'Escape') {
                event.preventDefault();
                closeHomeSearchSuggestions();
                homeSearchInput.focus();
            } else if (event.key === 'ArrowDown' && currentIndex < options.length - 1) {
                event.preventDefault();
                options[currentIndex + 1].focus();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                if (currentIndex <= 0) {
                    homeSearchInput.focus();
                } else {
                    options[currentIndex - 1].focus();
                }
            }
        });
        homeSearchAutocomplete.addEventListener('focusout', function (event) {
            if (!homeSearchAutocomplete.contains(event.relatedTarget)) {
                closeHomeSearchSuggestions();
            }
        });
    </script>

    <!-- KONTEN UTAMA -->
    <main class="main-content">

        <!-- DESTINASI UTAMA -->
        <section class="destination-section">

            <h2>Rekomendasi Untuk kamu</h2>

            <div class="destination-grid">
                <?php foreach ($destinasiUtama as $destination): ?>
                    <a href="FrontEnd/pages/detail-wisata.php?id=<?= rawurlencode($destination['id_wisata']); ?>" class="destination-card">
                        <img src="<?= htmlspecialchars(destinationPhotoSource((string) ($destination['gambar'] ?? 'FrontEnd/assets/images/img.png')), ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($destination['nama_wisata'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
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
                        <img src="<?= htmlspecialchars(destinationPhotoSource((string) ($destination['gambar'] ?? 'FrontEnd/assets/images/img.png')), ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($destination['nama_wisata'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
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

<script src="FrontEnd/Js/home-carousel.js?v=home-carousel-slide-3"></script>
<script src="FrontEnd/Js/home-preference-modal.js?v=home-preference-tour-1"></script>
<script src="FrontEnd/Js/api-endpoint-labels.js?v=popup-removed-20261130"></script>
<script src="FrontEnd/Js/server-health.js?v=20261204-server-health"></script>
</body>
</html>