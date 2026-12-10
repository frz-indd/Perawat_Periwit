
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | Explore Majaku</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Fragment+Mono:ital@0;1&family=Frank+Ruhl+Libre:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Kaushan+Script&family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <script src="../Js/site-theme.js?v=theme-mode-1"></script>
    <link rel="stylesheet" href="../CSS/auth.css?v=shared-layout-4">
    <link rel="stylesheet" href="../CSS/theme.css?v=public-light-glow-2">
    <link rel="stylesheet" href="../CSS/site-theme.css?v=liquid-glass-theme-7">
</head>

<body>

    <header class="auth-header">
        <a href="../index.html" class="brand-name">
            Explore Majaku
        </a>
    </header>

    <main class="auth-wrapper">

        <section class="auth-image-section">
            <div class="image-overlay"></div>

            <div class="image-content">
                <h1>
                    Jelajahi<br>
                    majalengka dan<br>
                    kuningan dengan<br>
                    Mudah
                </h1>

                <p>
                    Temukan Rekomendasi<br>
                    Wisata dan jadikan wisata<br>
                    favoritmu!
                </p>
            </div>
        </section>

        <section class="auth-form-section">
            <div class="auth-form-container register-container">

                <h2 class="auth-title">REGISTER</h2>

                <form
                    id="registerForm"
                    action="../../Backend/api/fungsi_register.php"
                    data-api-url="../../Backend/api/fungsi_register.php"
                    method="post"
                    novalidate
                >

                    <fieldset class="registration-question" id="categoryPreferenceQuestion">
                        <legend>1. Kamu suka wisata seperti apa?</legend>
                        <p class="registration-question__hint">
                            Pilih jenis wisata yang paling ingin kamu kunjungi.
                        </p>
                        <div
                            class="registration-options registration-options--categories"
                            id="categoryPreferenceOptions"
                            data-api-url="../../Backend/api/categories.php"
                            role="radiogroup"
                            aria-label="Jenis wisata yang disukai"
                            aria-describedby="categoryPreferenceError"
                        >
                            <span class="registration-options__status" role="status">
                                Memuat jenis wisata...
                            </span>
                        </div>
                        <p class="registration-question__error" id="categoryPreferenceError" role="alert" hidden></p>
                    </fieldset>

                    <fieldset class="registration-question" id="travelPurposeQuestion">
                        <legend>2. Kamu berwisata untuk apa?</legend>
                        <p class="registration-question__hint">
                            Pilih tujuan perjalananmu.
                        </p>
                        <div
                            class="registration-options registration-options--purposes"
                            role="radiogroup"
                            aria-label="Tujuan perjalanan"
                            aria-describedby="travelPurposeError"
                        >
                            <div class="registration-choice">
                                <input
                                    class="registration-choice__input"
                                    type="radio"
                                    id="travelPurposeFamily"
                                    name="travel_purpose"
                                    value="family"
                                    required
                                >
                                <label class="registration-choice__label" for="travelPurposeFamily">
                                    <i class="bi bi-people-fill" aria-hidden="true"></i>
                                    <span>Bersama keluarga</span>
                                </label>
                            </div>
                            <div class="registration-choice">
                                <input
                                    class="registration-choice__input"
                                    type="radio"
                                    id="travelPurposeFriends"
                                    name="travel_purpose"
                                    value="friends"
                                    required
                                >
                                <label class="registration-choice__label" for="travelPurposeFriends">
                                    <i class="bi bi-person-hearts" aria-hidden="true"></i>
                                    <span>Bersama teman</span>
                                </label>
                            </div>
                            <div class="registration-choice">
                                <input
                                    class="registration-choice__input"
                                    type="radio"
                                    id="travelPurposeSelfHealing"
                                    name="travel_purpose"
                                    value="self_healing"
                                    required
                                >
                                <label class="registration-choice__label" for="travelPurposeSelfHealing">
                                    <i class="bi bi-stars" aria-hidden="true"></i>
                                    <span>Self-healing</span>
                                </label>
                            </div>
                        </div>
                        <p class="registration-question__error" id="travelPurposeError" role="alert" hidden></p>
                    </fieldset>

                    <div class="form-group">
                        <label for="registerIdentity">
                            Email atau Nomor Telepon
                        </label>

                        <input
                            type="text"
                            id="registerIdentity"
                            name="identity"
                            class="auth-input"
                            placeholder="Masukkan email atau nomor telepon"
                            autocomplete="username"
                            maxlength="255"
                            required
                        >

                        <div class="invalid-feedback">
                            Email/No telepon wajib di isi.
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="registerPassword">Password</label>

                        <div class="password-wrapper">
                            <input
                                type="password"
                                id="registerPassword"
                                name="password"
                                class="auth-input"
                                placeholder="Masukkan password kamu"
                                autocomplete="new-password"
                                minlength="8"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                data-target="registerPassword"
                                aria-label="Tampilkan password"
                            >
                                <i class="bi bi-eye-slash"></i>
                            </button>
                        </div>

                        <div class="invalid-feedback">
                            Password wajib diisi.
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirmPassword">
                            Verifikasi Password
                        </label>

                        <div class="password-wrapper">
                            <input
                                type="password"
                                id="confirmPassword"
                                name="confirmPassword"
                                class="auth-input"
                                placeholder="Masukkan ulang password kamu"
                                autocomplete="new-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                data-target="confirmPassword"
                                aria-label="Tampilkan password"
                            >
                                <i class="bi bi-eye-slash"></i>
                            </button>
                        </div>

                        <div
                            class="invalid-feedback"
                            id="confirmPasswordError"
                        >
                            Verifikasi password wajib diisi.
                        </div>
                    </div>

                    <button type="submit" class="auth-button">
                        Register
                    </button>

                </form>

                <div class="divider">
                    <span></span>
                    <p>Atau</p>
                    <span></span>
                </div>

                <div
                    id="registerMessage"
                    class="alert alert-danger mt-3 d-none"
                    role="alert"
                    aria-live="polite"
                ></div>

                <button
                    type="button"
                    class="social-button"
                    id="googleRegister"
                    data-api-url="../../Backend/api/google_login.php?intent=register"
                >
                    <span class="google-icon">
                        <svg viewBox="0 0 24 24" width="28" height="28">
                            <path fill="#4285F4" d="M21.35 12.27c0-.79-.07-1.55-.22-2.27H12v4.3h5.24a4.48 4.48 0 0 1-1.94 2.94v2.45h3.14c1.84-1.69 2.91-4.18 2.91-7.42z"/>
                            <path fill="#34A853" d="M12 21.5c2.63 0 4.84-.87 6.45-2.36l-3.14-2.45c-.87.58-1.98.92-3.31.92-2.54 0-4.69-1.72-5.46-4.03H3.3v2.52A9.74 9.74 0 0 0 12 21.5z"/>
                            <path fill="#FBBC05" d="M6.54 13.58A5.85 5.85 0 0 1 6.23 12c0-.55.1-1.09.31-1.58V7.9H3.3A9.74 9.74 0 0 0 2.25 12c0 1.57.38 3.05 1.05 4.1l3.24-2.52z"/>
                            <path fill="#EA4335" d="M12 6.39c1.43 0 2.71.49 3.72 1.45l2.79-2.79C16.84 3.43 14.63 2.5 12 2.5a9.74 9.74 0 0 0-8.7 5.4l3.24 2.52C7.31 8.11 9.46 6.39 12 6.39z"/>
                        </svg>
                    </span>

                    <span>Daftar dengan Google</span>
                </button>

                <div class="switch-auth">
                    <span>Sudah punya akun?</span>
                    <a href="Login.php">LOGIN</a>
                </div>

            </div>
        </section>

    </main>

    <div
        class="auth-success-modal"
        id="authSuccessModal"
        hidden
    >
        <section
            class="auth-success-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="authSuccessTitle"
            aria-describedby="authSuccessDescription"
        >
            <span class="auth-success-icon" aria-hidden="true"></span>
            <h2 id="authSuccessTitle"></h2>
            <p id="authSuccessDescription"></p>
            <button type="button" class="auth-success-button" id="authSuccessConfirm">
                OK
            </button>
        </section>
    </div>

    <script src="../Js/auth.js?v=auth-split-1"></script>
    <script src="../Js/register.js?v=auth-split-1"></script>
    <script src="../Js/api-endpoint-labels.js?v=popup-removed-20261130"></script>

<script src="../Js/server-health.js?v=20261204-server-health"></script>
</body>
</html>
