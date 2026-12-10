<?php
session_start();

$userId = filter_var($_SESSION["id_user"] ?? null, FILTER_VALIDATE_INT);
if ($userId === false || $userId === null || $userId < 1) {
    header("Location: Login.php", true, 303);
    exit;
}

$_SESSION["csrf_token"] = bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preferensi Wisata | Explore Majaku</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Frank+Ruhl+Libre:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="../Js/site-theme.js?v=theme-mode-1"></script>
    <link rel="stylesheet" href="../CSS/auth.css?v=shared-layout-4">
    <link rel="stylesheet" href="../CSS/theme.css?v=public-light-glow-2">
    <link rel="stylesheet" href="../CSS/site-theme.css?v=liquid-glass-theme-7">
</head>
<body>
    <header class="auth-header">
        <a href="../../index.php" class="brand-name">Explore Majaku</a>
    </header>
    <main class="auth-wrapper">
        <section class="auth-image-section">
            <div class="image-overlay"></div>
            <div class="image-content">
                <h1>Jelajahi<br>majalengka dan<br>kuningan dengan<br>Mudah</h1>
                <p>Temukan Rekomendasi<br>Wisata dan jadikan wisata<br>favoritmu!</p>
            </div>
        </section>
        <section class="auth-form-section">
            <div class="auth-form-container register-container">
                <h1 class="auth-title">PREFERENSI WISATA</h1>
                <p>Pilih preferensimu agar rekomendasi destinasi lebih sesuai.</p>
                <form id="googlePreferencesForm" data-api-url="../../Backend/api/save_user_preference.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8"); ?>">
                    <fieldset class="registration-question" id="categoryPreferenceQuestion">
                        <legend>1. Kamu suka wisata seperti apa?</legend>
                        <p class="registration-question__hint">Pilih jenis wisata yang paling ingin kamu kunjungi.</p>
                        <div
                            class="registration-options registration-options--categories"
                            id="categoryPreferenceOptions"
                            data-api-url="../../Backend/api/categories.php"
                            role="radiogroup"
                            aria-label="Jenis wisata yang disukai"
                            aria-describedby="categoryPreferenceError"
                        >
                            <span class="registration-options__status" role="status">Memuat jenis wisata...</span>
                        </div>
                        <p class="registration-question__error" id="categoryPreferenceError" role="alert" hidden></p>
                    </fieldset>
                    <fieldset class="registration-question" id="travelPurposeQuestion">
                        <legend>2. Kamu berwisata untuk apa?</legend>
                        <p class="registration-question__hint">Pilih tujuan perjalananmu.</p>
                        <div class="registration-options registration-options--purposes" role="radiogroup" aria-label="Tujuan perjalanan" aria-describedby="travelPurposeError">
                            <div class="registration-choice">
                                <input class="registration-choice__input" type="radio" id="travelPurposeFamily" name="travel_purpose" value="family" required>
                                <label class="registration-choice__label" for="travelPurposeFamily"><i class="bi bi-people-fill" aria-hidden="true"></i><span>Bersama keluarga</span></label>
                            </div>
                            <div class="registration-choice">
                                <input class="registration-choice__input" type="radio" id="travelPurposeFriends" name="travel_purpose" value="friends" required>
                                <label class="registration-choice__label" for="travelPurposeFriends"><i class="bi bi-person-hearts" aria-hidden="true"></i><span>Bersama teman</span></label>
                            </div>
                            <div class="registration-choice">
                                <input class="registration-choice__input" type="radio" id="travelPurposeSelfHealing" name="travel_purpose" value="self_healing" required>
                                <label class="registration-choice__label" for="travelPurposeSelfHealing"><i class="bi bi-stars" aria-hidden="true"></i><span>Self-healing</span></label>
                            </div>
                        </div>
                        <p class="registration-question__error" id="travelPurposeError" role="alert" hidden></p>
                    </fieldset>
                    <div class="alert alert-danger mt-3 d-none" id="googlePreferenceMessage" role="alert" aria-live="polite"></div>
                    <button class="auth-button" id="googlePreferenceSubmit" type="submit">Lihat Rekomendasi</button>
                </form>
            </div>
        </section>
    </main>
    <script src="../Js/google-preferences.js?v=google-preferences-1"></script>
</body>
</html>
