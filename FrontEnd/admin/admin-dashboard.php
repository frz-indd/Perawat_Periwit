<?php
declare(strict_types=1);
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$frontEndPosition = strpos($scriptPath, '/FrontEnd/');
$appBasePath = $frontEndPosition !== false
    ? substr($scriptPath, 0, $frontEndPosition)
    : rtrim(dirname(dirname($scriptPath)), '/.');

$pageConfig = [
    'apiDashboardUrl' => $appBasePath . '/api/admin/dashboard',
    'apiLogoutUrl' => $appBasePath . '/api/admin/logout',
    'apiSummaryUrl' => $appBasePath . '/api/admin/dashboard/summary',
    'apiReviewsUrl' => $appBasePath . '/api/admin/reviews',
    'loginUrl' => $appBasePath . '/FrontEnd/auth/login-admin.php',
    'homeUrl' => $appBasePath . '/index.php',
    'appBasePath' => $appBasePath,
    'refreshIntervalMs' => 30000,
];

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | Explore Majaku Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kaushan+Script&family=Poppins:wght@400;500;600;700&family=Frank+Ruhl+Libre:wght@500;600;700&family=Noto+Serif:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="../CSS/admin-data-wisata.css?v=20261201-v23-ticket-format" rel="stylesheet">
    <link href="../CSS/admin-dashboard.css?v=<?= time() ?>" rel="stylesheet">
    <style>
        .admin-dashboard-home .admin-navbar-profile-photo { width: 30px; height: 30px; flex: 0 0 30px; border-radius: 50%; object-fit: cover; }
        body.admin-wisata-page.admin-dashboard-home { overflow-x: hidden; }
        body.admin-wisata-page.admin-dashboard-home .admin-topbar { position: absolute; }
        body.admin-wisata-page.admin-dashboard-home .admin-sidebar { box-shadow: 4px 0 12px rgba(0, 0, 0, .24); }
        body.admin-wisata-page.admin-dashboard-home .admin-sidebar { overflow-x: hidden; overflow-y: auto; }
        body.admin-wisata-page.admin-dashboard-home .admin-sidebar__bottom { position: sticky; right: auto; bottom: 0; left: auto; z-index: 2; flex: 0 0 auto; width: 100%; margin-top: auto; }
        body.admin-wisata-page.admin-dashboard-home .admin-topbar { box-shadow: 0 5px 9px rgba(0, 0, 0, .24); }
        body.admin-wisata-page.admin-dashboard-home .metric-card { box-shadow: 0 5px 11px rgba(0, 0, 0, .24); }
        body.admin-wisata-page.admin-dashboard-home .metric-card:hover { box-shadow: 0 7px 14px rgba(0, 0, 0, .28); }
        body.admin-wisata-page.admin-dashboard-home .metric-card__body { align-items: center; }
        body.admin-wisata-page.admin-dashboard-home .metric-card__icon { flex: 0 0 48px; width: 48px; height: 48px; transform: translate(-4px, 9px); }
        body.admin-wisata-page.admin-dashboard-home .dashboard-hero .admin-page-heading h1 { font-weight: 600; }
        body.admin-wisata-page.admin-dashboard-home .admin-main { padding-right: 30px; }
        body.admin-wisata-page.admin-dashboard-home .admin-content { width: 100%; max-width: none; min-width: 0; }
        body.admin-wisata-page.admin-dashboard-home .dashboard-hero { margin-right: -30px; }
        body.admin-wisata-page.admin-dashboard-home .dashboard-hero { background-position: center 35%; }
        body.admin-wisata-page.admin-dashboard-home .dashboard-recent__heading h2 { text-shadow: 0 2px 3px rgba(0, 0, 0, .24); }
        @media (min-width: 901px) {
            body.admin-wisata-page.admin-dashboard-home .admin-main { padding-top: 62px; }
        }
        @media (max-width: 900px) {
            body.admin-wisata-page.admin-dashboard-home .admin-mobile-bar { position: static; }
            body.admin-wisata-page.admin-dashboard-home .admin-main { padding-top: 0; padding-right: 16px; padding-left: 16px; }
            body.admin-wisata-page.admin-dashboard-home .dashboard-hero { margin-right: -16px; margin-left: -16px; }
            body.admin-wisata-page.admin-dashboard-home .metric-card__icon { flex-basis: 40px; width: 40px; height: 40px; transform: translate(-3px, 7px); }
        }
    </style>
</head>
<body class="admin-wisata-page admin-dashboard-home admin-route-pending">
    <aside class="admin-sidebar" id="adminSidebar">
        <a class="admin-brand" href="<?= e($pageConfig['homeUrl']) ?>">Explore Majaku</a>
        <button class="sidebar-collapse" id="sidebarCollapse" type="button" aria-label="Ciutkan navigasi">
            <i class="bi bi-chevron-left"></i>
        </button>
        <nav class="admin-nav" aria-label="Navigasi admin">
<a class="admin-nav__item is-active" href="admin-dashboard.php" aria-current="page"><svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M29.3779 14.7592L16.5917 1.22811L15.7347 0.320671C15.5394 0.115276 15.2753 0 15.0001 0C14.7248 0 14.4607 0.115276 14.2655 0.320671L0.622239 14.7592C0.422144 14.9702 0.264006 15.2215 0.157159 15.4984C0.0503114 15.7752 -0.00307949 16.0718 0.000137159 16.3708C0.0133734 17.6041 0.982925 18.5886 2.14771 18.5886H3.55406V30H26.4461V18.5886H27.8822C28.448 18.5886 28.9808 18.3539 29.3812 17.93C29.5783 17.7219 29.7346 17.4745 29.8408 17.202C29.947 16.9296 30.0011 16.6376 30 16.3428C30 15.7472 29.7783 15.1831 29.3779 14.7592ZM16.8531 27.4774H13.147V20.33H16.8531V27.4774ZM24.0635 16.066V27.4774H18.9709V19.4891C18.9709 18.7148 18.3786 18.0876 17.6473 18.0876H12.3528C11.6215 18.0876 11.0292 18.7148 11.0292 19.4891V27.4774H5.93657V16.066H2.75988L15.0034 3.11307L15.7678 3.92241L27.2435 16.066H24.0635Z" fill="currentColor"/></svg><span>Dashboard</span></a><a class="admin-nav__item" href="data-wisata.php"><svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M9.64341 26.7858H4.01842C3.80529 26.7858 3.6009 26.7011 3.4502 26.5504C3.29951 26.3997 3.21484 26.1953 3.21484 25.9822V15.8036C3.21484 15.4167 3.29106 15.0336 3.43913 14.6761C3.5872 14.3186 3.80423 13.9938 4.07783 13.7202C4.35143 13.4466 4.67625 13.2296 5.03372 13.0815C5.3912 12.9334 5.77434 12.8572 6.16127 12.8572H9.64341V26.7858ZM15.8041 3.21436C16.5856 3.21436 17.335 3.52478 17.8876 4.07734C18.4401 4.62991 18.7506 5.37934 18.7506 6.16078V26.7858H11.2506V6.16078C11.2506 5.37934 11.561 4.62991 12.1135 4.07734C12.6661 3.52478 13.4155 3.21436 14.197 3.21436H15.8041ZM23.8398 8.5715C24.6213 8.5715 25.3707 8.88192 25.9233 9.43449C26.4758 9.98705 26.7863 10.7365 26.7863 11.5179V25.9822C26.7863 26.1953 26.7016 26.3997 26.5509 26.5504C26.4002 26.7011 26.1958 26.7858 25.9827 26.7858H20.3577V8.5715H23.8398Z" fill="currentColor"/></svg><span>Data Wisata</span></a>
<a class="admin-nav__item" href="admin-resource.php?section=kategori"><svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12.5 3.75H5C4.66848 3.75 4.35054 3.8817 4.11612 4.11612C3.8817 4.35054 3.75 4.66848 3.75 5V12.5C3.75 12.8315 3.8817 13.1495 4.11612 13.3839C4.35054 13.6183 4.66848 13.75 5 13.75H12.5C12.8315 13.75 13.1495 13.6183 13.3839 13.3839C13.6183 13.1495 13.75 12.8315 13.75 12.5V5C13.75 4.66848 13.6183 4.35054 13.3839 4.11612C13.1495 3.8817 12.8315 3.75 12.5 3.75ZM25 16.25H17.5C17.1685 16.25 16.8505 16.3817 16.6161 16.6161C16.3817 16.8505 16.25 17.1685 16.25 17.5V25C16.25 25.3315 16.3817 25.6495 16.6161 25.8839C16.8505 26.1183 17.1685 26.25 17.5 26.25H25C25.3315 26.25 25.6495 26.1183 25.8839 25.8839C26.1183 25.6495 26.25 25.3315 26.25 25V17.5C26.25 17.1685 26.1183 16.8505 25.8839 16.6161C25.6495 16.3817 25.3315 16.25 25 16.25ZM21.25 3.75C18.4925 3.75 16.25 5.9925 16.25 8.75C16.25 11.5075 18.4925 13.75 21.25 13.75C24.0075 13.75 26.25 11.5075 26.25 8.75C26.25 5.9925 24.0075 3.75 21.25 3.75ZM8.75 16.25C5.9925 16.25 3.75 18.4925 3.75 21.25C3.75 24.0075 5.9925 26.25 8.75 26.25C11.5075 26.25 13.75 24.0075 13.75 21.25C13.75 18.4925 11.5075 16.25 8.75 16.25Z" fill="currentColor"/></svg><span>Kategori</span></a><a class="admin-nav__item" href="admin-resource.php?section=fasilitas"><svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
<path d="M29.9207 10.77C29.8266 10.4923 29.6531 10.2482 29.4217 10.068C29.1903 9.88777 28.9111 9.77936 28.6187 9.75616L20.0672 9.07675L16.3666 0.886334C16.2488 0.622537 16.0571 0.398481 15.8147 0.241206C15.5723 0.0839307 15.2896 0.000158797 15.0006 2.25538e-07C14.7117 -0.000158346 14.4288 0.0833032 14.1863 0.240312C13.9437 0.397321 13.7518 0.621167 13.6336 0.884834L9.9331 9.07675L1.38155 9.75616C1.09423 9.77892 0.819551 9.88396 0.590375 10.0587C0.361199 10.2335 0.18723 10.4705 0.0892797 10.7416C-0.00867062 11.0126 -0.0264541 11.3061 0.038057 11.587C0.102568 11.8678 0.246642 12.1242 0.453042 12.3253L6.77258 18.485L4.53757 28.1617C4.4697 28.4546 4.49145 28.7612 4.6 29.0416C4.70854 29.322 4.89886 29.5633 5.14627 29.7342C5.39368 29.9051 5.68675 29.9977 5.98745 30C6.28815 30.0022 6.5826 29.9141 6.83258 29.747L15.0001 24.3027L23.1677 29.747C23.4232 29.9166 23.7245 30.0039 24.0311 29.9972C24.3377 29.9905 24.635 29.8901 24.8828 29.7094C25.1306 29.5287 25.3172 29.2765 25.4173 28.9867C25.5175 28.6969 25.5265 28.3833 25.4432 28.0882L22.6997 18.4895L29.5037 12.3673C29.9492 11.9654 30.1127 11.3384 29.9207 10.77Z" fill="currentColor"/>
</svg><span>Fasilitas</span></a><a class="admin-nav__item" href="admin-resource.php?section=ulasan"><svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
<path d="M25 3.75H5C3.625 3.75 2.5 4.875 2.5 6.25V21.25C2.5 22.625 3.625 23.75 5 23.75H8.75V26.25C8.75 26.7 8.9875 27.1125 9.3875 27.3375C9.57862 27.4453 9.79475 27.5009 10.0142 27.4987C10.2336 27.4965 10.4486 27.4366 10.6375 27.325L16.5875 23.75H24.9875C26.3625 23.75 27.4875 22.625 27.4875 21.25V6.25C27.4875 4.875 26.3625 3.75 24.9875 3.75H25ZM25 21.25H16.25C16.025 21.25 15.8 21.3125 15.6125 21.425L11.25 24.0375V22.5C11.25 21.8125 10.6875 21.25 10 21.25H5V6.25H25V21.25Z" fill="currentColor"/>
<path d="M7.5 11.25H11.25V13.75H7.5V11.25ZM13.75 11.25H22.5V13.75H13.75V11.25ZM18.75 16.25H22.5V18.75H18.75V16.25ZM7.5 16.25H16.25V18.75H7.5V16.25Z" fill="currentColor"/>
</svg><span>Ulasan</span></a><a class="admin-nav__item" href="admin-resource.php?section=pengguna"><svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
<path d="M20.8981 24.69L20.0981 18.285C19.9848 17.3778 19.5439 16.5432 18.8583 15.9383C18.1728 15.3333 17.2899 14.9996 16.3756 15H13.6206C12.7068 15.0003 11.8245 15.3342 11.1395 15.9391C10.4545 16.544 10.0139 17.3782 9.90062 18.285L9.09937 24.69C9.0554 25.0419 9.08679 25.3991 9.19147 25.7379C9.29615 26.0768 9.47171 26.3894 9.70651 26.6552C9.9413 26.921 10.2299 27.1338 10.5533 27.2794C10.8766 27.4251 11.2272 27.5003 11.5819 27.5H18.4169C18.7714 27.5001 19.1219 27.4248 19.4451 27.279C19.7683 27.1333 20.0567 26.9205 20.2914 26.6547C20.5261 26.389 20.7015 26.0764 20.8061 25.7376C20.9107 25.3989 20.9421 25.0418 20.8981 24.69Z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"/>
<path d="M18.75 6.25C18.75 8.32107 17.0711 10 15 10C12.9289 10 11.25 8.32107 11.25 6.25C11.25 4.17893 12.9289 2.5 15 2.5C17.0711 2.5 18.75 4.17893 18.75 6.25Z" stroke-width="2" stroke="currentColor"/>
<path d="M7.5 11.25C7.5 12.6307 6.38071 13.75 5 13.75C3.61929 13.75 2.5 12.6307 2.5 11.25C2.5 9.86929 3.61929 8.75 5 8.75C6.38071 8.75 7.5 9.86929 7.5 11.25Z" stroke-width="2" stroke="currentColor"/>
<path d="M27.5 11.25C27.5 12.6307 26.3807 13.75 25 13.75C23.6193 13.75 22.5 12.6307 22.5 11.25C22.5 9.86929 23.6193 8.75 25 8.75C26.3807 8.75 27.5 9.86929 27.5 11.25Z" stroke-width="2" stroke="currentColor"/>
<path d="M5.00023 17.5H4.61773C4.02593 17.4999 3.4533 17.7098 3.0017 18.0923C2.5501 18.4747 2.24883 19.005 2.15148 19.5887L1.73523 22.0887C1.67549 22.4469 1.69451 22.8138 1.79094 23.1639C1.88738 23.514 2.05892 23.8389 2.29364 24.116C2.52836 24.393 2.82062 24.6156 3.1501 24.7683C3.47957 24.921 3.83835 25 4.20148 25H8.75023M25.0002 17.5H25.3827C25.9745 17.4999 26.5472 17.7098 26.9988 18.0923C27.4504 18.4747 27.7516 19.005 27.849 19.5887L28.2652 22.0887C28.325 22.4469 28.306 22.8138 28.2095 23.1639C28.1131 23.514 27.9415 23.8389 27.7068 24.116C27.4721 24.393 27.1798 24.6156 26.8504 24.7683C26.5209 24.921 26.1621 25 25.799 25H21.2502" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"/>
</svg><span>Pengguna</span></a></nav>
        <div class="admin-sidebar__bottom">
            <a class="admin-nav__item" href="admin-resource.php?section=profil"><svg class="admin-sidebar-profile-svg admin-shared-profile-svg" width="30" height="30" viewBox="0 0 50 50" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><circle cx="25" cy="25" r="23.25" stroke="currentColor" stroke-width="3.5"/><circle cx="25" cy="19.5" r="7.2" stroke="currentColor" stroke-width="3.5"/><path d="M11.6581 41.8744C11.8349 39.5233 12.7279 37.8651 13.8837 36.6628C15.1698 35.3233 16.8605 34.4744 18.4698 33.9721C18.5489 33.9535 18.6314 33.9559 18.7093 33.9791C18.8889 34.0281 19.0588 34.1075 19.2116 34.214C20.3767 35 22.407 36.0465 25 36.0465C27.593 36.0465 29.6233 35 30.7884 34.214C30.9413 34.1083 31.1112 34.0297 31.2907 33.9814C31.3684 33.9574 31.4509 33.9542 31.5302 33.9721C33.1395 34.4744 34.8302 35.3233 36.1163 36.6628C37.2721 37.8651 38.1628 39.5233 38.3419 41.8744" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Profil admin</span></a>
            <button class="admin-nav__item admin-logout" id="logoutButton" type="button"><i class="bi bi-box-arrow-right"></i><span>Logout</span></button>
        </div>
    </aside>

    <header class="admin-mobile-bar">
        <button class="mobile-menu-button" id="mobileMenuButton" type="button" aria-label="Buka navigasi"><i class="bi bi-list"></i></button>
        <span class="admin-mobile-brand">Explore Majaku</span>
        <button class="mobile-logout-button" id="mobileLogoutButton" type="button" aria-label="Logout"><i class="bi bi-box-arrow-right"></i></button>
    </header>

    <header class="admin-topbar">
        <a class="admin-topbar__profile-link" href="admin-resource.php?section=profil" aria-label="Buka Profil Admin"><img id="adminNavbarProfilePhoto" class="admin-navbar-profile-photo" alt="Foto profil admin" hidden><svg id="adminNavbarProfileFallback" class="admin-shared-profile-svg" width="30" height="30" viewBox="0 0 50 50" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><circle cx="25" cy="25" r="23.25" stroke="currentColor" stroke-width="3.5"/><circle cx="25" cy="19.5" r="7.2" stroke="currentColor" stroke-width="3.5"/><path d="M11.6581 41.8744C11.8349 39.5233 12.7279 37.8651 13.8837 36.6628C15.1698 35.3233 16.8605 34.4744 18.4698 33.9721C18.5489 33.9535 18.6314 33.9559 18.7093 33.9791C18.8889 34.0281 19.0588 34.1075 19.2116 34.214C20.3767 35 22.407 36.0465 25 36.0465C27.593 36.0465 29.6233 35 30.7884 34.214C30.9413 34.1083 31.1112 34.0297 31.2907 33.9814C31.3684 33.9574 31.4509 33.9542 31.5302 33.9721C33.1395 34.4744 34.8302 35.3233 36.1163 36.6628C37.2721 37.8651 38.1628 39.5233 38.3419 41.8744" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Admin 1</span></a>
    </header>

    <main class="admin-main" aria-label="Konten dashboard admin">

        <div class="admin-content" id="adminContent">
            <div class="dashboard-hero">
            <div class="admin-page-heading">
                <div>
                    <h1>Selamat datang di Dashboard Admin</h1>
                    <p>Kelola informasi destinasi wisata Explore MajaKu dengan mudah</p>
                </div>
            </div>

            <section class="dashboard-summary" aria-labelledby="summaryTitle">
                <h2 class="visually-hidden" id="summaryTitle">Ringkasan Data</h2>
                <div class="dashboard-metrics" id="dashboardMetrics" aria-live="polite" aria-busy="true">
                    <article class="metric-card metric-card--wisata" data-card="total_wisata">
                        <div class="metric-card__body">
                            <div class="metric-card__icon" aria-hidden="true">
                                <!-- Total Wisata: 3 batang; kiri membulat di kiri atas, tengah membulat di kedua sudut atas, kanan membulat di kanan atas -->
                                <svg viewBox="0 0 40 40" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M0 38.8V22a5 5 0 0 1 5-5H11V38.8a1.2 1.2 0 0 1-1.2 1.2H1.2A1.2 1.2 0 0 1 0 38.8Z"/>
                                    <path d="M14 38.8V5a5 5 0 0 1 5-5H21a5 5 0 0 1 5 5V38.8a1.2 1.2 0 0 1-1.2 1.2H15.2A1.2 1.2 0 0 1 14 38.8Z"/>
                                    <path d="M29 10H35a5 5 0 0 1 5 5V38.8a1.2 1.2 0 0 1-1.2 1.2H30.2A1.2 1.2 0 0 1 29 38.8Z"/>
                                </svg>
                            </div>
                            <div class="metric-card__info">
                                <p class="metric-card__label">Total Wisata</p>
                                <strong class="metric-card__value" data-metric="total_wisata">—</strong>
                            </div>
                        </div>
                        <div class="metric-card__trend" data-trend="total_wisata" hidden></div>
                        <p class="metric-card__empty" hidden>Belum ada data statistik<br>yang tersedia.</p>
                    </article>
                    <article class="metric-card metric-card--kategori" data-card="total_kategori">
                        <div class="metric-card__body">
                            <div class="metric-card__icon" aria-hidden="true">
                                <!-- Total Kategori: kotak, lingkaran / lingkaran, kotak -->
                                <svg viewBox="0 0 33 33" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                                    <rect x="0" y="0" width="14.7" height="14.7" rx="1.6"/>
                                    <circle cx="25.65" cy="7.35" r="7.35"/>
                                    <circle cx="7.35" cy="25.65" r="7.35"/>
                                    <rect x="18.3" y="18.3" width="14.7" height="14.7" rx="1.6"/>
                                </svg>
                            </div>
                            <div class="metric-card__info">
                                <p class="metric-card__label">Total Kategori</p>
                                <strong class="metric-card__value" data-metric="total_kategori">—</strong>
                            </div>
                        </div>
                        <div class="metric-card__trend" data-trend="total_kategori" hidden></div>
                        <p class="metric-card__empty" hidden>Belum ada data statistik<br>yang tersedia.</p>
                    </article>
                    <article class="metric-card metric-card--ulasan" data-card="total_ulasan">
                        <div class="metric-card__body">
                            <div class="metric-card__icon" aria-hidden="true">
                                <!-- Total Ulasan: balon outline tebal, ekor kiri bawah, 2 baris teks (pendek-panjang / panjang-pendek) -->
                                <svg viewBox="0 0 38 37" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M5 1.95H33a3 3 0 0 1 3.05 3.05V25.75a3 3 0 0 1-3 3H21.5L12 34.5V28.75H5A3 3 0 0 1 1.95 25.75V5A3 3 0 0 1 5 1.95Z" stroke="currentColor" stroke-width="3.9" stroke-linejoin="round"/>
                                    <rect x="7.8" y="11.75" width="5.4" height="3.3" rx="0.5" fill="currentColor"/>
                                    <rect x="17.1" y="11.75" width="13.6" height="3.3" rx="0.5" fill="currentColor"/>
                                    <rect x="7.8" y="19.35" width="13.2" height="3.3" rx="0.5" fill="currentColor"/>
                                    <rect x="25.1" y="19.35" width="5.6" height="3.3" rx="0.5" fill="currentColor"/>
                                </svg>
                            </div>
                            <div class="metric-card__info">
                                <p class="metric-card__label">Total Ulasan</p>
                                <strong class="metric-card__value" data-metric="total_ulasan">—</strong>
                            </div>
                        </div>
                        <div class="metric-card__trend" data-trend="total_ulasan" hidden></div>
                        <p class="metric-card__empty" hidden>Belum ada data statistik<br>yang tersedia.</p>
                    </article>
                    <article class="metric-card metric-card--pengguna" data-card="total_pengguna">
                        <div class="metric-card__body">
                            <div class="metric-card__icon" aria-hidden="true">
                                <!-- Total Pengguna: kepala tengah + badan, dua kepala kecil + lengan melengkung di kiri/kanan -->
                                <svg viewBox="0 0 36 35" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="17.9" cy="5.6" r="4.5"/>
                                    <circle cx="5.1" cy="12.5" r="2.75"/>
                                    <circle cx="30.7" cy="12.5" r="2.75"/>
                                    <path d="M10.8 31L11.9 21.8C12.2 19.2 14.2 17.5 17.9 17.5C21.6 17.5 23.6 19.2 23.9 21.8L25 31A3 3 0 0 1 22 34H13.8A3 3 0 0 1 10.8 31Z"/>
                                    <path d="M5.8 20.2C2.6 20.9 1.1 23 1.1 25.8V27.8A3 3 0 0 0 4.1 30.9H10.8"/>
                                    <path d="M30 20.2C33.2 20.9 34.7 23 34.7 25.8V27.8A3 3 0 0 1 31.7 30.9H25"/>
                                </svg>
                            </div>
                            <div class="metric-card__info">
                                <p class="metric-card__label">Total Pengguna</p>
                                <strong class="metric-card__value" data-metric="total_pengguna">—</strong>
                            </div>
                        </div>
                        <div class="metric-card__trend" data-trend="total_pengguna" hidden></div>
                        <p class="metric-card__empty" hidden>Belum ada data statistik<br>yang tersedia.</p>
                    </article>
                </div>

                <!-- State view: gagal memuat data -->
                <div class="dashboard-state-view" id="stateError" hidden>
                    <div class="dashboard-state-view__icon">
                        <svg viewBox="0 0 90 90" fill="none" aria-hidden="true">
                            <circle cx="45" cy="45" r="44" stroke="#e60000" stroke-width="1.2"/>
                            <path d="M20 20L70 70M70 20L20 70" stroke="#e60000" stroke-width="5.5" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <h2 class="dashboard-state-view__title dashboard-state-view__title--danger">Gagal memuat data dashboard</h2>
                    <p class="dashboard-state-view__desc">Gagal memuat data dashboard. Silakan coba kembali.</p>
                    <button type="button" class="dashboard-state-view__btn" id="stateErrorBtn">Coba lagi</button>
                </div>

                <!-- State view: koneksi internet terputus -->
                <div class="dashboard-state-view" id="stateOffline" hidden>
                    <div class="dashboard-state-view__icon">
                        <svg viewBox="0 0 90 90" fill="none" aria-hidden="true">
                            <circle cx="45" cy="45" r="44" stroke="#176f60" stroke-width="1.2"/>
                            <path d="M18 40A33.5 33.5 0 0 1 72 40" stroke="#176f60" stroke-width="2.2" stroke-linecap="round"/>
                            <path d="M28.5 52A18 18 0 0 1 61.5 52" stroke="#176f60" stroke-width="2.2" stroke-linecap="round"/>
                            <circle cx="45" cy="60" r="2.8" stroke="#176f60" stroke-width="1.6"/>
                        </svg>
                    </div>
                    <h2 class="dashboard-state-view__title">Koneksi internet terputus</h2>
                    <p class="dashboard-state-view__desc">Koneksi internet terputus. Periksa jaringan Anda.</p>
                    <button type="button" class="dashboard-state-view__btn" id="stateOfflineBtn">Coba lagi</button>
                </div>

                <!-- State view: kesalahan server (tanpa ikon) -->
                <div class="dashboard-state-view" id="stateServer" hidden>
                    <div class="dashboard-state-view__icon"></div>
                    <h2 class="dashboard-state-view__title">Terjadi kesalahan pada server</h2>
                    <p class="dashboard-state-view__desc">Terjadi kesalahan pada server. Silakan coba beberapa saat lagi.</p>
                    <button type="button" class="dashboard-state-view__btn" id="stateServerBtn">Coba lagi</button>
                </div>
            </section>
            </div>

            <section class="dashboard-recent" aria-labelledby="recentTitle">
                <div class="dashboard-recent__heading">
                    <h2 id="recentTitle">5 Wisata Terbaru</h2>
                </div>
                <div class="dashboard-recent__table-wrap">
                    <table class="dashboard-recent__table">
                        <colgroup>
                            <col>
                            <col>
                            <col>
                            <col>
                            <col>
                        </colgroup>
                        <thead><tr><th>Foto</th><th>Nama wisata</th><th>Wilayah</th><th>Kategori</th><th>Ditambahkan<br>Pada Tanggal</th></tr></thead>
                        <tbody id="recentDestinationRows"><tr><td colspan="5" class="dashboard-recent__state">Memuat wisata terbaru...</td></tr></tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>

    <div class="admin-sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="logout-modal" id="logoutModal" hidden>
        <div class="logout-modal__backdrop" id="logoutModalBackdrop"></div>
        <div class="logout-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="logoutModalTitle" aria-describedby="logoutModalText">
            <div class="logout-modal__icon" aria-hidden="true">
                <svg viewBox="1.5 1.5 21 21" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M13 7V3H3v18h10v-4"/>
                    <path d="M10 12h11"/>
                    <path d="M17 8l4 4-4 4"/>
                </svg>
            </div>
            <h2 class="logout-modal__title" id="logoutModalTitle">Apakah Anda yakin ingin keluar dari admin panel Explore MajaKu?</h2>
            <p class="logout-modal__text" id="logoutModalText">Sesi anda akan berakhir</p>
            <div class="logout-modal__actions">
                <button class="logout-modal__button logout-modal__button--confirm" id="logoutConfirmButton" type="button" data-api-url="<?= e($pageConfig['apiLogoutUrl']) ?>" data-api-method="POST">Ya, Keluar</button>
                <button class="logout-modal__button logout-modal__button--cancel" id="logoutCancelButton" type="button">Batal</button>
            </div>
        </div>
    </div>

    <script>
    (function () {
        'use strict';

        const config = <?= json_encode($pageConfig, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const tokenKey = 'admin_token';
        const RECENT_LIMIT = 5;
        const numberFormat = new Intl.NumberFormat('id-ID');
        let refreshTimer = null;
        let isLoading = false;
        let routeVerified = false;

        /* ---------- Token & sesi ---------- */
        function readStorage(storageName) {
            try {
                return window[storageName].getItem(tokenKey) || '';
            } catch (storageError) {
                return '';
            }
        }

        function getToken() {
            const storedToken = readStorage('localStorage') || readStorage('sessionStorage');
            if (storedToken) {
                return storedToken;
            }
            const cookie = document.cookie.split('; ').find(function (entry) {
                return entry.indexOf(tokenKey + '=') === 0;
            });
            if (!cookie) {
                return '';
            }
            try {
                return decodeURIComponent(cookie.slice(tokenKey.length + 1));
            } catch (cookieError) {
                return '';
            }
        }

        async function refreshNavbarProfile(token) {
            const photo = document.getElementById('adminNavbarProfilePhoto');
            const fallback = document.getElementById('adminNavbarProfileFallback');
            try {
                const response = await fetch(config.apiDashboardUrl.replace(/\/dashboard$/, '/profile'), {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' },
                    cache: 'no-store'
                });
                if (!response.ok) return;
                const payload = await response.json();
                const profile = payload && payload.data || {};
                const username = String(profile.username || '').trim();
                if (username) {
                    const usernameLabel = document.querySelector('.admin-topbar__profile-link span');
                    if (usernameLabel) usernameLabel.textContent = username;
                }
                const imageUrl = String(profile.image_url || '').trim();
                if (!imageUrl) {
                    photo.hidden = true;
                    fallback.hidden = false;
                    return;
                }
                photo.onload = function () { photo.hidden = false; fallback.hidden = true; };
                photo.onerror = function () { photo.hidden = true; fallback.hidden = false; };
                const cacheBustedImageUrl = /^(data:|blob:)/i.test(imageUrl)
                    ? imageUrl
                    : imageUrl + (imageUrl.indexOf('?') >= 0 ? '&' : '?') + 'v=' + Date.now();
                photo.src = cacheBustedImageUrl;
            } catch (error) {
                // Ikon profil bawaan tetap digunakan jika data profil tidak dapat dimuat.
            }
        }

        function clearToken() {
            try { window.localStorage.removeItem(tokenKey); } catch (storageError) {}
            try { window.sessionStorage.removeItem(tokenKey); } catch (storageError) {}
            document.cookie = tokenKey + '=; path=/; max-age=0; SameSite=Lax';
        }

        function redirectToLogin(unauthorized) {
            stopAutoRefresh();
            window.location.replace(unauthorized ? config.loginUrl + '?status=401' : config.loginUrl);
        }

        /* ---------- Utilitas ---------- */
        const contentEl = document.getElementById('adminContent');
        const stateIds = ['stateError', 'stateOffline', 'stateServer'];
        const metricKeys = ['total_wisata', 'total_kategori', 'total_ulasan', 'total_pengguna'];

        const trendIcons = {
            up: '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 14V2.5M3.5 7L8 2.5 12.5 7"/></svg>',
            down: '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v11.5M3.5 9L8 13.5 12.5 9"/></svg>',
            flat: '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 8h11M9 4.5l4 3.5-4 3.5"/></svg>'
        };

        function escapeHtml(value) {
            return String(value).replace(/[&<>"']/g, function (char) {
                return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char];
            });
        }

        function pad(number) {
            return String(number).padStart(2, '0');
        }

        // Tanggal dari database (YYYY-MM-DD, dengan/tanpa jam) otomatis menjadi dd/mm/yyyy.
        function formatDate(value) {
            if (!value) {
                return '-';
            }
            const text = String(value).trim();
            const iso = text.match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (iso) {
                return iso[3] + '/' + iso[2] + '/' + iso[1];
            }
            if (/^\d{2}\/\d{2}\/\d{4}$/.test(text)) {
                return text;
            }
            const parsed = new Date(text);
            if (!Number.isNaN(parsed.getTime())) {
                return pad(parsed.getDate()) + '/' + pad(parsed.getMonth() + 1) + '/' + parsed.getFullYear();
            }
            return text;
        }

        // Angka valid atau null (null / '' / teks bukan angka dianggap tidak ada).
        function readNumber(value) {
            if (value === null || value === undefined || value === '' || typeof value === 'boolean') {
                return null;
            }
            const number = Number(value);
            return Number.isFinite(number) ? number : null;
        }

        /* ---------- State view ---------- */
        function showStateView(id) {
            stateIds.forEach(function (stateId) {
                const element = document.getElementById(stateId);
                if (element) {
                    element.hidden = stateId !== id;
                }
            });
            // Saat state view tampil, judul + kartu + tabel disembunyikan lewat CSS (.has-state).
            contentEl.classList.toggle('has-state', Boolean(id));
        }

        function hideAllStateViews() {
            showStateView(null);
        }

        /* ---------- Kartu statistik ---------- */
        // Selisih jumlah dibanding bulan lalu, selalu dihitung ulang dari response API terbaru.
        // Format yang dikenali (pakai salah satu):
        //   1) data.tren = { total_wisata: 5, ... }  (juga data.perubahan / data.trend; angka atau {selisih: 5})
        //   2) data.total_wisata_tren / _selisih / _perubahan = 5
        //   3) data.total_wisata_bulan_lalu = 40  -> selisih = total sekarang - 40
        //      atau data.bulan_lalu = { total_wisata: 40, ... }
        // Null = API hanya mengirim total saat ini, tanpa data pembanding bulan lalu.
        function resolveTrend(data, key, current) {
            const shortKey = key.replace(/^total_/, '');
            const pick = function (source) {
                if (!source || typeof source !== 'object') {
                    return undefined;
                }
                return source[key] !== undefined ? source[key] : source[shortKey];
            };

            const deltaSources = [data.tren, data.perubahan, data.trend];
            for (let i = 0; i < deltaSources.length; i += 1) {
                let entry = pick(deltaSources[i]);
                if (entry && typeof entry === 'object') {
                    entry = entry.selisih !== undefined ? entry.selisih
                        : (entry.perubahan !== undefined ? entry.perubahan : entry.nilai);
                }
                const delta = readNumber(entry);
                if (delta !== null) {
                    return delta;
                }
            }

            const flatNames = ['_tren', '_selisih', '_perubahan'];
            for (let j = 0; j < flatNames.length; j += 1) {
                const flatDelta = readNumber(data[key + flatNames[j]]);
                if (flatDelta !== null) {
                    return flatDelta;
                }
            }

            let previous = readNumber(data[key + '_bulan_lalu']);
            if (previous === null) {
                previous = readNumber(pick(data.bulan_lalu));
            }
            if (previous !== null) {
                return current - previous;
            }

            return null;
        }

        function renderTrend(element, delta) {
            let icon = trendIcons.flat;
            let text = 'Tetap';
            if (delta > 0) {
                icon = trendIcons.up;
                text = '+' + numberFormat.format(delta) + ' dr bulan lalu';
            } else if (delta < 0) {
                icon = trendIcons.down;
                text = numberFormat.format(delta) + ' dr bulan lalu';
            }
            element.innerHTML = icon + '<span>' + escapeHtml(text) + '</span>';
        }

        function renderTrendUnavailable(element) {
            // Jangan menyebut "Tetap" bila API tidak memberi data pembanding bulan lalu.
            element.innerHTML = trendIcons.flat + '<span>Data tren belum tersedia</span>';
        }

        function renderMetrics(data) {
            metricKeys.forEach(function (key) {
                const card = document.querySelector('[data-card="' + key + '"]');
                if (!card) {
                    return;
                }
                const valueEl = card.querySelector('[data-metric]');
                const trendEl = card.querySelector('[data-trend]');
                const emptyEl = card.querySelector('.metric-card__empty');
                const value = readNumber(data[key]);
                const hasValue = value !== null && value > 0;
                const trend = hasValue ? resolveTrend(data, key, value) : null;

                card.classList.toggle('is-empty', !hasValue);
                card.classList.toggle('is-no-trend', !hasValue || trend === null);
                valueEl.hidden = !hasValue;
                emptyEl.hidden = hasValue;
                trendEl.hidden = !hasValue;

                if (hasValue) {
                    valueEl.textContent = numberFormat.format(value);
                    if (trend !== null) {
                        renderTrend(trendEl, trend);
                    } else {
                        renderTrendUnavailable(trendEl);
                    }
                }
                card.classList.remove('is-loading');
            });
        }

        function setMetricsLoading(isLoadingMetrics) {
            const metrics = document.getElementById('dashboardMetrics');
            metrics.setAttribute('aria-busy', isLoadingMetrics ? 'true' : 'false');
            metrics.classList.toggle('is-loading', isLoadingMetrics);

            if (!isLoadingMetrics) {
                document.querySelectorAll('.metric-card.is-loading').forEach(function (card) {
                    card.classList.remove('is-loading');
                });
                return;
            }

            metricKeys.forEach(function (key) {
                const card = document.querySelector('[data-card="' + key + '"]');
                if (!card) return;
                card.classList.add('is-loading');
                card.classList.remove('is-empty', 'is-no-trend');
                const value = card.querySelector('[data-metric]');
                value.textContent = '';
                value.hidden = false;
                card.querySelector('[data-trend]').hidden = true;
                card.querySelector('.metric-card__empty').hidden = true;
            });
        }

        /* ---------- Tabel Wisata Terbaru ---------- */
        function resolveDestinationPhotoUrl(value) {
            let source = String(value || '').trim();
            if (!source) return '';
            source = source.replace(/\\/g, '/');
            if (/^[a-z]:\//i.test(source)) source = source.replace(/^[a-z]:\/+/, '');

            if (/^data:image\//i.test(source) || /^blob:/i.test(source)) {
                return source;
            }
            if (/^(https?:)?\/\//i.test(source)) {
                try {
                    const photoUrl = new URL(source, window.location.href);
                    const isLocalHost = /^(localhost|127(?:\.\d{1,3}){3}|\[::1\])$/i.test(photoUrl.hostname);
                    if (!isLocalHost && photoUrl.origin !== window.location.origin) {
                        return photoUrl.href;
                    }
                    // Database lama bisa menyimpan URL localhost. Ambil path-nya
                    // agar gambar dimuat dari domain aplikasi yang sedang dibuka.
                    source = photoUrl.pathname;
                } catch (invalidUrl) {
                    return '';
                }
            } else if (/^[a-z][a-z0-9+.-]*:/i.test(source)) {
                return '';
            }

            const frontEndIndex = source.toLowerCase().lastIndexOf('/frontend/');
            if (frontEndIndex >= 0) {
                source = source.slice(frontEndIndex + 1);
            } else if (/^\/?frontend\//i.test(source)) {
                source = source.replace(/^\/+/, '');
            } else {
                const assetsIndex = source.toLowerCase().lastIndexOf('/assets/images/');
                if (assetsIndex >= 0) {
                    source = 'FrontEnd' + source.slice(assetsIndex);
                } else if (/^\/?assets\/images\//i.test(source)) {
                    source = 'FrontEnd/' + source.replace(/^\/+/, '');
                } else {
                    source = 'FrontEnd/assets/images/wisata/' + source.split('/').pop();
                }
            }

            return new URL(config.appBasePath + '/' + source.replace(/^\/+/, ''), window.location.origin).href;
        }

        function renderRecentDestinations(items) {
            const tbody = document.getElementById('recentDestinationRows');
            const rows = items.slice(0, RECENT_LIMIT);
            document.getElementById('recentTitle').textContent = rows.length === RECENT_LIMIT
                ? '5 Wisata Terbaru'
                : 'Wisata Terbaru';
            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="5" class="dashboard-recent__state">Belum ada data wisata.</td></tr>';
                return;
            }
            tbody.innerHTML = rows.map(function (item) {
                // Dukungan nama field dari API dashboard dan endpoint wisata admin.
                const photoValue = item.foto || item.foto_wisata || item.image || item.link_foto || item.url_foto || item.gambar || item.gambar_wisata || item.path_foto || '';
                const photoUrl = resolveDestinationPhotoUrl(photoValue);
                const fallbackUrl = photoValue
                    ? resolveDestinationPhotoUrl(String(photoValue).replace(/\\/g, '/').split('/').pop())
                    : '';
                const photo = photoUrl
                    ? '<img src="' + escapeHtml(photoUrl) + '" data-photo-fallback="' + escapeHtml(fallbackUrl) + '" alt="Foto ' + escapeHtml(item.nama_wisata || '') + '" loading="lazy">'
                    : '<span class="dashboard-recent__no-photo"><i class="bi bi-image"></i></span>';
                // Ikuti kontrak API dashboard summary: jangan mengganti data
                // tabel dengan field perkiraan dari endpoint lain.
                const addedAt = item.tanggal_ditambahkan || '';
                return '<tr><td class="dashboard-recent__photo">' + photo + '</td>'
                    + '<td>' + escapeHtml(item.nama_wisata || '-') + '</td>'
                    + '<td>' + escapeHtml(item.wilayah || '-') + '</td>'
                    + '<td>' + escapeHtml(item.kategori || '-') + '</td>'
                    + '<td>' + escapeHtml(formatDate(addedAt)) + '</td></tr>';
            }).join('');

            // Foto yang gagal dimuat diganti placeholder agar tinggi baris tetap sama.
            tbody.querySelectorAll('img').forEach(function (img) {
                img.addEventListener('error', function () {
                    const fallback = img.dataset.photoFallback || '';
                    if (fallback && img.dataset.fallbackAttempted !== 'true' && img.src !== fallback) {
                        img.dataset.fallbackAttempted = 'true';
                        img.src = fallback;
                        return;
                    }
                    const holder = document.createElement('span');
                    holder.className = 'dashboard-recent__no-photo';
                    holder.innerHTML = '<i class="bi bi-image"></i>';
                    img.replaceWith(holder);
                });
            });
        }

        /* ---------- Muat data dashboard dari API dashboard summary ---------- */
        async function loadSummary(token, showLoading) {
            const shouldShowLoading = showLoading !== false;
            if (isLoading) {
                return;
            }
            if (navigator.onLine === false) {
                showStateView('stateOffline');
                return;
            }
            isLoading = true;
            if (shouldShowLoading) {
                setMetricsLoading(true);
            }
            try {
                let response;
                try {
                    const summaryUrl = config.apiSummaryUrl + (config.apiSummaryUrl.indexOf('?') !== -1 ? '&' : '?') + '_t=' + Date.now();
                    response = await fetch(summaryUrl, {
                        method: 'GET',
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: { 'Accept': 'application/json', 'Authorization': 'Bearer ' + token }
                    });
                } catch (networkError) {
                    // Tidak ada respons sama sekali = koneksi terputus.
                    showStateView('stateOffline');
                    return;
                }

                if (response.status === 401 || response.status === 403) {
                    clearToken();
                    redirectToLogin(true);
                    return;
                }

                const payload = await response.json().catch(function () { return null; });

                if (response.status >= 500 || (payload && payload.status === 'server_error')) {
                    showStateView('stateServer');
                    return;
                }
                if (!response.ok || !payload || payload.status !== 'success' ||
                    !payload.data || typeof payload.data !== 'object') {
                    showStateView('stateError');
                    return;
                }
                const summaryHasAllMetrics = metricKeys.every(function (key) {
                    const total = readNumber(payload.data[key]);
                    return total !== null && total >= 0;
                });
                if (!summaryHasAllMetrics || !Array.isArray(payload.data.wisata_terbaru)) {
                    showStateView('stateError');
                    return;
                }

                // Gunakan endpoint yang sama dengan halaman Ulasan agar totalnya identik.
                let reviewsResponse;
                try {
                    const reviewsUrl = config.apiReviewsUrl + (config.apiReviewsUrl.indexOf('?') !== -1 ? '&' : '?') + '_t=' + Date.now();
                    reviewsResponse = await fetch(reviewsUrl, {
                        method: 'GET',
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: { 'Accept': 'application/json', 'Authorization': 'Bearer ' + token }
                    });
                } catch (networkError) {
                    showStateView('stateOffline');
                    return;
                }
                if (reviewsResponse.status === 401 || reviewsResponse.status === 403) {
                    clearToken();
                    redirectToLogin(true);
                    return;
                }
                if (reviewsResponse.status >= 500) {
                    showStateView('stateServer');
                    return;
                }
                const reviewsPayload = await reviewsResponse.json().catch(function () { return null; });
                if (reviewsPayload && reviewsPayload.status === 'server_error') {
                    showStateView('stateServer');
                    return;
                }
                if (!reviewsResponse.ok || !reviewsPayload || reviewsPayload.status !== 'success' || !Array.isArray(reviewsPayload.data)) {
                    showStateView('stateError');
                    return;
                }
                const reviewsTotal = readNumber(reviewsPayload.total);
                payload.data.total_ulasan = reviewsTotal !== null ? reviewsTotal : reviewsPayload.data.length;
                hideAllStateViews();
                renderMetrics(payload.data);
                renderRecentDestinations(Array.isArray(payload.data.wisata_terbaru) ? payload.data.wisata_terbaru : []);
            } finally {
                if (shouldShowLoading) {
                    setMetricsLoading(false);
                }
                isLoading = false;
            }
        }

        // Muat ulang data otomatis tiap interval, hanya saat tab sedang dibuka.
        function startAutoRefresh(token) {
            stopAutoRefresh();
            refreshTimer = window.setInterval(function () {
                if (!document.hidden) {
                    loadSummary(token, false);
                }
            }, config.refreshIntervalMs);
        }

        function stopAutoRefresh() {
            if (refreshTimer) {
                window.clearInterval(refreshTimer);
                refreshTimer = null;
            }
        }

        /* ---------- Verifikasi sesi admin ---------- */
        async function protectRoute(token) {
            let response;
            if (navigator.onLine === false) {
                document.body.classList.remove('admin-route-pending');
                showStateView('stateOffline');
                return;
            }
            try {
                response = await fetch(config.apiDashboardUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'Authorization': 'Bearer ' + token }
                });
            } catch (requestError) {
                // Navbar tetap tampil bersama state view (sesuai desain).
                document.body.classList.remove('admin-route-pending');
                showStateView('stateOffline');
                return;
            }

            if (response.status === 401 || response.status === 403) {
                clearToken();
                redirectToLogin(true);
                return;
            }
            if (response.status >= 500) {
                document.body.classList.remove('admin-route-pending');
                showStateView('stateServer');
                return;
            }

            const payload = await response.json().catch(function () { return null; });
            if (payload && payload.status === 'server_error') {
                document.body.classList.remove('admin-route-pending');
                showStateView('stateServer');
                return;
            }
            if (!response.ok) {
                document.body.classList.remove('admin-route-pending');
                showStateView('stateError');
                return;
            }
            if (!payload || payload.status !== 'success' ||
                !payload.auth || payload.auth.role !== 'admin') {
                document.body.classList.remove('admin-route-pending');
                showStateView('stateError');
                return;
            }

            routeVerified = true;
            document.body.classList.remove('admin-route-pending');
            hideAllStateViews();
            loadSummary(token);
            startAutoRefresh(token);
        }

        /* ---------- Logout ---------- */
        async function logout() {
            const token = getToken();
            stopAutoRefresh();
            try {
                if (token) {
                    await fetch(config.apiLogoutUrl, {
                        method: 'POST', credentials: 'same-origin',
                        headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
                    });
                }
            } catch (error) {
            } finally {
                clearToken();
                redirectToLogin(false);
            }
        }

        const logoutModal = document.getElementById('logoutModal');
        const logoutConfirmButton = document.getElementById('logoutConfirmButton');
        const logoutCancelButton = document.getElementById('logoutCancelButton');
        let lastFocusedElement = null;

        function openLogoutModal() {
            lastFocusedElement = document.activeElement;
            setMobileSidebar(false);
            logoutModal.hidden = false;
            document.body.classList.add('logout-modal-open');
            window.requestAnimationFrame(function () {
                logoutModal.classList.add('is-visible');
                logoutCancelButton.focus();
            });
        }

        function closeLogoutModal() {
            logoutModal.classList.remove('is-visible');
            document.body.classList.remove('logout-modal-open');
            window.setTimeout(function () {
                logoutModal.hidden = true;
                if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
                    lastFocusedElement.focus();
                }
            }, 180);
        }

        function setMobileSidebar(open) {
            const button = document.getElementById('mobileMenuButton');
            document.body.classList.toggle('mobile-sidebar-open', open);
            button.setAttribute('aria-label', open ? 'Tutup navigasi' : 'Buka navigasi');
        }

        document.getElementById('logoutButton').addEventListener('click', openLogoutModal);
        document.getElementById('mobileLogoutButton').addEventListener('click', openLogoutModal);
        logoutCancelButton.addEventListener('click', closeLogoutModal);
        document.getElementById('logoutModalBackdrop').addEventListener('click', closeLogoutModal);
        logoutConfirmButton.addEventListener('click', function () {
            logoutConfirmButton.disabled = true;
            logoutCancelButton.disabled = true;
            logoutConfirmButton.textContent = 'Memproses...';
            logout();
        });

        // Tombol "Coba lagi" pada semua state view.
        stateIds.forEach(function (stateId) {
            const button = document.getElementById(stateId + 'Btn');
            if (!button) {
                return;
            }
            button.addEventListener('click', function () {
                const currentToken = getToken();
                if (!currentToken) {
                    redirectToLogin(false);
                    return;
                }
                hideAllStateViews();
                if (routeVerified) {
                    loadSummary(currentToken);
                } else {
                    protectRoute(currentToken);
                }
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !logoutModal.hidden && !logoutConfirmButton.disabled) {
                closeLogoutModal();
            }
        });

        document.getElementById('sidebarCollapse').addEventListener('click', function () {
            const collapsed = document.body.classList.toggle('sidebar-collapsed');
            this.setAttribute('aria-label', collapsed ? 'Bentangkan navigasi' : 'Ciutkan navigasi');
            this.firstElementChild.className = collapsed ? 'bi bi-chevron-right' : 'bi bi-chevron-left';
        });

        document.getElementById('mobileMenuButton').addEventListener('click', function () {
            setMobileSidebar(!document.body.classList.contains('mobile-sidebar-open'));
        });

        document.getElementById('sidebarBackdrop').addEventListener('click', function () {
            setMobileSidebar(false);
        });

        const token = getToken();
        if (!token) {
            redirectToLogin(false);
            return;
        }

        // Saat tab kembali dibuka atau jendela difokuskan, langsung segarkan data.
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden && routeVerified) {
                loadSummary(token, false);
                refreshNavbarProfile(token);
            }
        });

        window.addEventListener('focus', function () {
            if (!document.hidden && routeVerified) {
                loadSummary(token, false);
                refreshNavbarProfile(token);
            }
        });

        window.addEventListener('offline', function () {
            if (routeVerified || !document.body.classList.contains('admin-route-pending')) {
                showStateView('stateOffline');
            }
        });

        window.addEventListener('online', function () {
            const activeToken = getToken();
            if (!activeToken) {
                redirectToLogin(false);
                return;
            }
            if (routeVerified) {
                loadSummary(activeToken, false);
            } else {
                protectRoute(activeToken);
            }
        });

        refreshNavbarProfile(token);
        protectRoute(token);
    })();
    </script>
<script src="../Js/api-endpoint-labels.js?v=popup-removed-20261130"></script>
</body>
</html>
