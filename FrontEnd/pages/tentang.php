<?php
session_start();
require_once __DIR__ . '/navbar-profile-session.php';
?>
<!DOCTYPE html>
<html lang="id" class="html-tentang">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang Kami | Explore Majaku</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fragment+Mono:ital@0;1&family=Kaushan+Script&family=Noto+Serif:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="../Js/site-theme.js?v=theme-mode-1"></script>
    <link rel="stylesheet" href="../CSS/edit-profil.css?v=profile-scroll-fix-1">
    <link rel="stylesheet" href="../CSS/theme.css?v=mobile-responsive-all-1">
    <link rel="stylesheet" href="../CSS/tentang.css?v=responsive-layout-55">
    <link rel="stylesheet" href="../CSS/navbar-common.css?v=mobile-responsive-all-1">
    <link rel="stylesheet" href="../CSS/site-theme.css?v=liquid-glass-theme-7">
</head>
<body class="about-page halaman-tentang site-navbar-page">

    <header class="ep-navbar site-navbar">
        <div class="ep-navbar__inner">
            <a class="ep-logo" href="../../index.php">Explore Majaku</a>
            <nav class="ep-menu" aria-label="Menu utama">
                <a class="ep-menu__beranda" href="../../index.php">Beranda</a>
                <details name="site-category-menu" class="category-dropdown ep-menu__kategori">
                    <summary>
                        <span>Kategori</span>
                        <span class="ep-menu__panah" aria-hidden="true"></span>
                    </summary>
                    <div class="category-menu">
                        <a href="kategori.php?kategori=alam">Wisata Alam &amp; pegunungan</a>
                        <a href="kategori.php?kategori=air-curug">Wisata Air &amp; Curug</a>
                        <a href="kategori.php?kategori=buatan-kuliner">Wisata Buatan &amp; Kuliner</a>
                        <a href="kategori.php?kategori=sejarah-budaya">Wisata Sejarah &amp; Budaya</a>
                    </div>
                </details>
                <a class="ep-menu__tentang" href="tentang.php" aria-current="page">Tentang</a>
            </nav>
            <div class="ep-aksi">
                    <svg viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" aria-hidden="true">
                        <circle cx="17" cy="17" r="11.5"/>
                        <path d="M25.5 25.5L36 36"/>
                    </svg>
                </a>
                <a class="ep-ikon ep-ikon--profil<?= fotoNavbarClass() ?>" href="profil.php" aria-label="Profil">
                    <svg viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="20" cy="20" r="18.2"/>
                        <circle cx="20" cy="16.2" r="5.8"/>
                        <path d="M9 33.5C9.7 29.2 12.2 26 15.2 25.2C17 26.6 23 26.6 24.8 25.2C27.8 26 30.3 29.2 31 33.5"/>
                    </svg>
                    <?= fotoNavbarMarkup() ?>
                </a>
            </div>
        </div>
    </header>

    <main>
        <section class="about-hero" aria-label="Tentang Explore Majaku">
            <div class="about-hero-images" aria-hidden="true">
                <img src="../assets/images/telaga.png" alt="Telaga">
                <img src="../assets/images/makanan.png" alt="Makanan">
                <img src="../assets/images/pamoroan.jpg" alt="Pamoroan">
            </div>
            <div class="about-hero-shade"></div>
            <div class="about-hero-copy">
                <h1>Explore MajaKu</h1>
                <p>Solusi Terbaik untuk menemukan destinasi wisata menarik di wilayah<br class="br-d">majalengka dan kuningan</p>
            </div>
        </section>

        <section class="about-content" aria-label="Informasi tentang Explore Majaku">
            <article class="about-card about-intro">
                <h2 data-about="intro-title">Tentang Kami</h2>
                <p data-about="intro-content">Explore MajaKu adalah platform informasi wisata yang membantu pengguna menemukan dan mengenal berbagai destinasi wisata di Majalengka dan Kuningan. Kami menyediakan informasi destinasi, lokasi, fasilitas, harga tiket, jam operasional, dan ulasan untuk memudahkan wisatawan.</p>
            </article>

            <div class="about-purpose">
                <article class="about-card about-visi">
                    <h2 data-about="vision-title">Visi</h2>
                    <p data-about="vision-content">Menjadi platform wisata terpercaya yang mendukung pengembangan pariwisata wilayah Majalengka dan Kuningan.</p>
                </article>
                <article class="about-card about-misi">
                    <h2 data-about="mission-title">Misi</h2>
                    <p data-about="mission-content">Menyediakan informasi wisata yang akurat dan terkini. Memudahkan wisatawan dalam merencanakan perjalanan.</p>
                </article>
            </div>

            <section class="about-benefits">
                <h2>Kenapa Memilih Explore MajaKu?</h2>
                <div class="benefit-grid">
                    <article class="benefit-card bc-1">
                        <svg class="benefit-clip-icon" viewBox="0 0 44 53" aria-hidden="true">
                            <rect x="0" y="6" width="44" height="47" rx="8" fill="currentColor"></rect>
                            <rect x="13" y="1.5" width="18" height="12" rx="4.5" fill="currentColor" stroke="#eef2ee" stroke-width="3" paint-order="stroke"></rect>
                            <path d="M11.5 33.5L19.5 41.5L33 26" fill="none" stroke="#eef2ee" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"></path>
                        </svg>
                        <div class="benefit-text">
                            <strong class="benefit-title">Informasi Lengkap</strong>
                            <span class="benefit-desc">Semua Kebutuhan Wisata<br>dalam satu platform</span>
                        </div>
                    </article>
                    <article class="benefit-card bc-2">
                        <svg class="benefit-thumb-icon" viewBox="50 56 249 235" aria-hidden="true">
                            <path d="M50 157H126V82Q126 62 140 58Q146 56 150 57C163 90 185 140 220 160V262L150 290H95C65 262 50 215 50 157Z"></path>
                            <path d="M245 142H298V282H245Q235 282 235 272V152Q235 142 245 142Z"></path>
                        </svg>
                        <div class="benefit-text">
                            <strong class="benefit-title">Mudah diakses</strong>
                            <span class="benefit-desc">Tampilan sederhana<br>dan User-friendly</span>
                        </div>
                    </article>
                    <article class="benefit-card bc-3">
                        <svg class="benefit-trust-icon" viewBox="0 0 54 58" aria-hidden="true">
                            <path d="M3 3H51V42H35L27 53L19 42H3Z"></path>
                            <path d="M15 22L24 31L39 14"></path>
                        </svg>
                        <div class="benefit-text">
                            <strong class="benefit-title">Terpercaya</strong>
                            <span class="benefit-desc">Informasi Valid dan<br>update</span>
                        </div>
                    </article>
                </div>
            </section>
        </section>
    </main>

<p class="about-api-notice" data-about-error role="status" hidden></p>
<script src="../Js/tentang.js?v=1"></script>
<script src="../Js/api-endpoint-labels.js?v=popup-removed-20261130"></script>
<script src="../Js/server-health.js?v=20261204-server-health"></script>
</body>
</html>
