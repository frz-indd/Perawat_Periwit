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
    'apiDestinationsUrl' => $appBasePath . '/api/admin/destinations',
    'apiCategoriesUrl' => $appBasePath . '/api/admin/categories',
    'apiFacilitiesUrl' => $appBasePath . '/api/admin/facilities',
    'apiRegionsUrl' => $appBasePath . '/api/admin/regions',
    'apiLogoutUrl' => $appBasePath . '/api/admin/logout',
    'loginUrl' => $appBasePath . '/FrontEnd/auth/login-admin.php',
    'formUrl' => $appBasePath . '/FrontEnd/admin/form-wisata.php',
    'uploadBaseUrl' => $appBasePath . '/',
    'homeUrl' => $appBasePath . '/index.php',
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
    <title>Data Wisata | Explore Majaku Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kaushan+Script&family=Poppins:wght@400;500;600;700&family=Frank+Ruhl+Libre:wght@600;700&display=swap" rel="stylesheet">
    <link href="../CSS/admin-data-wisata.css?v=20261204-v25-horizontal-table" rel="stylesheet">
</head>
<?php $currentAdminPage = 'wisata'; ?>
<body class="admin-wisata-page">
    <aside class="admin-sidebar" id="adminSidebar">
        <a class="admin-brand" href="<?= e($pageConfig['homeUrl']) ?>">Explore Majaku</a>
        <button class="sidebar-collapse" id="sidebarCollapse" type="button" aria-label="Ciutkan navigasi">
            <i class="bi bi-chevron-left"></i>
        </button>
        <nav class="admin-nav" aria-label="Navigasi admin">
<a class="admin-nav__item" href="admin-dashboard.php"><svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M29.3779 14.7592L16.5917 1.22811L15.7347 0.320671C15.5394 0.115276 15.2753 0 15.0001 0C14.7248 0 14.4607 0.115276 14.2655 0.320671L0.622239 14.7592C0.422144 14.9702 0.264006 15.2215 0.157159 15.4984C0.0503114 15.7752 -0.00307949 16.0718 0.000137159 16.3708C0.0133734 17.6041 0.982925 18.5886 2.14771 18.5886H3.55406V30H26.4461V18.5886H27.8822C28.448 18.5886 28.9808 18.3539 29.3812 17.93C29.5783 17.7219 29.7346 17.4745 29.8408 17.202C29.947 16.9296 30.0011 16.6376 30 16.3428C30 15.7472 29.7783 15.1831 29.3779 14.7592ZM16.8531 27.4774H13.147V20.33H16.8531V27.4774ZM24.0635 16.066V27.4774H18.9709V19.4891C18.9709 18.7148 18.3786 18.0876 17.6473 18.0876H12.3528C11.6215 18.0876 11.0292 18.7148 11.0292 19.4891V27.4774H5.93657V16.066H2.75988L15.0034 3.11307L15.7678 3.92241L27.2435 16.066H24.0635Z" fill="currentColor"/></svg><span>Dashboard</span></a>
<a class="admin-nav__item is-active" href="data-wisata.php" aria-current="page"><svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M9.64341 26.7858H4.01842C3.80529 26.7858 3.6009 26.7011 3.4502 26.5504C3.29951 26.3997 3.21484 26.1953 3.21484 25.9822V15.8036C3.21484 15.4167 3.29106 15.0336 3.43913 14.6761C3.5872 14.3186 3.80423 13.9938 4.07783 13.7202C4.35143 13.4466 4.67625 13.2296 5.03372 13.0815C5.3912 12.9334 5.77434 12.8572 6.16127 12.8572H9.64341V26.7858ZM15.8041 3.21436C16.5856 3.21436 17.335 3.52478 17.8876 4.07734C18.4401 4.62991 18.7506 5.37934 18.7506 6.16078V26.7858H11.2506V6.16078C11.2506 5.37934 11.561 4.62991 12.1135 4.07734C12.6661 3.52478 13.4155 3.21436 14.197 3.21436H15.8041ZM23.8398 8.5715C24.6213 8.5715 25.3707 8.88192 25.9233 9.43449C26.4758 9.98705 26.7863 10.7365 26.7863 11.5179V25.9822C26.7863 26.1953 26.7016 26.3997 26.5509 26.5504C26.4002 26.7011 26.1958 26.7858 25.9827 26.7858H20.3577V8.5715H23.8398Z" fill="currentColor"/></svg><span>Data Wisata</span></a>
<a class="admin-nav__item" href="admin-resource.php?section=kategori"><svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12.5 3.75H5C4.66848 3.75 4.35054 3.8817 4.11612 4.11612C3.8817 4.35054 3.75 4.66848 3.75 5V12.5C3.75 12.8315 3.8817 13.1495 4.11612 13.3839C4.35054 13.6183 4.66848 13.75 5 13.75H12.5C12.8315 13.75 13.1495 13.6183 13.3839 13.3839C13.6183 13.1495 13.75 12.8315 13.75 12.5V5C13.75 4.66848 13.6183 4.35054 13.3839 4.11612C13.1495 3.8817 12.8315 3.75 12.5 3.75ZM25 16.25H17.5C17.1685 16.25 16.8505 16.3817 16.6161 16.6161C16.3817 16.8505 16.25 17.1685 16.25 17.5V25C16.25 25.3315 16.3817 25.6495 16.6161 25.8839C16.8505 26.1183 17.1685 26.25 17.5 26.25H25C25.3315 26.25 25.6495 26.1183 25.8839 25.8839C26.1183 25.6495 26.25 25.3315 26.25 25V17.5C26.25 17.1685 26.1183 16.8505 25.8839 16.6161C25.6495 16.3817 25.3315 16.25 25 16.25ZM21.25 3.75C18.4925 3.75 16.25 5.9925 16.25 8.75C16.25 11.5075 18.4925 13.75 21.25 13.75C24.0075 13.75 26.25 11.5075 26.25 8.75C26.25 5.9925 24.0075 3.75 21.25 3.75ZM8.75 16.25C5.9925 16.25 3.75 18.4925 3.75 21.25C3.75 24.0075 5.9925 26.25 8.75 26.25C11.5075 26.25 13.75 24.0075 13.75 21.25C13.75 18.4925 11.5075 16.25 8.75 16.25Z" fill="currentColor"/></svg><span>Kategori</span></a>
<a class="admin-nav__item" href="admin-resource.php?section=fasilitas"><svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
<path d="M29.9207 10.77C29.8266 10.4923 29.6531 10.2482 29.4217 10.068C29.1903 9.88777 28.9111 9.77936 28.6187 9.75616L20.0672 9.07675L16.3666 0.886334C16.2488 0.622537 16.0571 0.398481 15.8147 0.241206C15.5723 0.0839307 15.2896 0.000158797 15.0006 2.25538e-07C14.7117 -0.000158346 14.4288 0.0833032 14.1863 0.240312C13.9437 0.397321 13.7518 0.621167 13.6336 0.884834L9.9331 9.07675L1.38155 9.75616C1.09423 9.77892 0.819551 9.88396 0.590375 10.0587C0.361199 10.2335 0.18723 10.4705 0.0892797 10.7416C-0.00867062 11.0126 -0.0264541 11.3061 0.038057 11.587C0.102568 11.8678 0.246642 12.1242 0.453042 12.3253L6.77258 18.485L4.53757 28.1617C4.4697 28.4546 4.49145 28.7612 4.6 29.0416C4.70854 29.322 4.89886 29.5633 5.14627 29.7342C5.39368 29.9051 5.68675 29.9977 5.98745 30C6.28815 30.0022 6.5826 29.9141 6.83258 29.747L15.0001 24.3027L23.1677 29.747C23.4232 29.9166 23.7245 30.0039 24.0311 29.9972C24.3377 29.9905 24.635 29.8901 24.8828 29.7094C25.1306 29.5287 25.3172 29.2765 25.4173 28.9867C25.5175 28.6969 25.5265 28.3833 25.4432 28.0882L22.6997 18.4895L29.5037 12.3673C29.9492 11.9654 30.1127 11.3384 29.9207 10.77Z" fill="currentColor"/>
</svg><span>Fasilitas</span></a>
<a class="admin-nav__item" href="admin-resource.php?section=ulasan"><svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
<path d="M25 3.75H5C3.625 3.75 2.5 4.875 2.5 6.25V21.25C2.5 22.625 3.625 23.75 5 23.75H8.75V26.25C8.75 26.7 8.9875 27.1125 9.3875 27.3375C9.57862 27.4453 9.79475 27.5009 10.0142 27.4987C10.2336 27.4965 10.4486 27.4366 10.6375 27.325L16.5875 23.75H24.9875C26.3625 23.75 27.4875 22.625 27.4875 21.25V6.25C27.4875 4.875 26.3625 3.75 24.9875 3.75H25ZM25 21.25H16.25C16.025 21.25 15.8 21.3125 15.6125 21.425L11.25 24.0375V22.5C11.25 21.8125 10.6875 21.25 10 21.25H5V6.25H25V21.25Z" fill="currentColor"/>
<path d="M7.5 11.25H11.25V13.75H7.5V11.25ZM13.75 11.25H22.5V13.75H13.75V11.25ZM18.75 16.25H22.5V18.75H18.75V16.25ZM7.5 16.25H16.25V18.75H7.5V16.25Z" fill="currentColor"/>
</svg><span>Ulasan</span></a>
<a class="admin-nav__item" href="admin-resource.php?section=pengguna"><svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
<path d="M20.8981 24.69L20.0981 18.285C19.9848 17.3778 19.5439 16.5432 18.8583 15.9383C18.1728 15.3333 17.2899 14.9996 16.3756 15H13.6206C12.7068 15.0003 11.8245 15.3342 11.1395 15.9391C10.4545 16.544 10.0139 17.3782 9.90062 18.285L9.09937 24.69C9.0554 25.0419 9.08679 25.3991 9.19147 25.7379C9.29615 26.0768 9.47171 26.3894 9.70651 26.6552C9.9413 26.921 10.2299 27.1338 10.5533 27.2794C10.8766 27.4251 11.2272 27.5003 11.5819 27.5H18.4169C18.7714 27.5001 19.1219 27.4248 19.4451 27.279C19.7683 27.1333 20.0567 26.9205 20.2914 26.6547C20.5261 26.389 20.7015 26.0764 20.8061 25.7376C20.9107 25.3989 20.9421 25.0418 20.8981 24.69Z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"/>
<path d="M18.75 6.25C18.75 8.32107 17.0711 10 15 10C12.9289 10 11.25 8.32107 11.25 6.25C11.25 4.17893 12.9289 2.5 15 2.5C17.0711 2.5 18.75 4.17893 18.75 6.25Z" stroke-width="2" stroke="currentColor"/>
<path d="M7.5 11.25C7.5 12.6307 6.38071 13.75 5 13.75C3.61929 13.75 2.5 12.6307 2.5 11.25C2.5 9.86929 3.61929 8.75 5 8.75C6.38071 8.75 7.5 9.86929 7.5 11.25Z" stroke-width="2" stroke="currentColor"/>
<path d="M27.5 11.25C27.5 12.6307 26.3807 13.75 25 13.75C23.6193 13.75 22.5 12.6307 22.5 11.25C22.5 9.86929 23.6193 8.75 25 8.75C26.3807 8.75 27.5 9.86929 27.5 11.25Z" stroke-width="2" stroke="currentColor"/>
<path d="M5.00023 17.5H4.61773C4.02593 17.4999 3.4533 17.7098 3.0017 18.0923C2.5501 18.4747 2.24883 19.005 2.15148 19.5887L1.73523 22.0887C1.67549 22.4469 1.69451 22.8138 1.79094 23.1639C1.88738 23.514 2.05892 23.8389 2.29364 24.116C2.52836 24.393 2.82062 24.6156 3.1501 24.7683C3.47957 24.921 3.83835 25 4.20148 25H8.75023M25.0002 17.5H25.3827C25.9745 17.4999 26.5472 17.7098 26.9988 18.0923C27.4504 18.4747 27.7516 19.005 27.849 19.5887L28.2652 22.0887C28.325 22.4469 28.306 22.8138 28.2095 23.1639C28.1131 23.514 27.9415 23.8389 27.7068 24.116C27.4721 24.393 27.1798 24.6156 26.8504 24.7683C26.5209 24.921 26.1621 25 25.799 25H21.2502" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"/>
</svg><span>Pengguna</span></a>
        </nav>
        <div class="admin-sidebar__bottom">
            <a class="admin-nav__item" href="admin-resource.php?section=profil"><svg class="admin-shared-profile-svg" width="30" height="30" viewBox="0 0 50 50" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><circle cx="25" cy="25" r="23.25" stroke="currentColor" stroke-width="3.5"/><circle cx="25" cy="19.5" r="7.2" stroke="currentColor" stroke-width="3.5"/><path d="M11.6581 41.8744C11.8349 39.5233 12.7279 37.8651 13.8837 36.6628C15.1698 35.3233 16.8605 34.4744 18.4698 33.9721C18.5489 33.9535 18.6314 33.9559 18.7093 33.9791C18.8889 34.0281 19.0588 34.1075 19.2116 34.214C20.3767 35 22.407 36.0465 25 36.0465C27.593 36.0465 29.6233 35 30.7884 34.214C30.9413 34.1083 31.1112 34.0297 31.2907 33.9814C31.3684 33.9574 31.4509 33.9542 31.5302 33.9721C33.1395 34.4744 34.8302 35.3233 36.1163 36.6628C37.2721 37.8651 38.1628 39.5233 38.3419 41.8744" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Profil admin</span></a>
            <button class="admin-nav__item admin-logout" id="logoutButton" type="button" data-api-url="<?= e($pageConfig['apiLogoutUrl']) ?>" data-api-method="POST"><i class="bi bi-box-arrow-right"></i><span>Logout</span></button>
        </div>
    </aside>

    <header class="admin-mobile-bar">
        <button class="mobile-menu-button" id="mobileMenuButton" type="button" aria-label="Buka navigasi"><i class="bi bi-list"></i></button>
        <span class="admin-mobile-brand">Explore Majaku</span>
        <button class="mobile-logout-button" id="mobileLogoutButton" type="button" data-api-url="<?= e($pageConfig['apiLogoutUrl']) ?>" data-api-method="POST" aria-label="Logout"><i class="bi bi-box-arrow-right"></i></button>
    </header>

    <header class="admin-topbar">
        <a class="admin-topbar__profile-link" href="admin-resource.php?section=profil" aria-label="Buka Profil Admin"><svg class="admin-shared-profile-svg" width="30" height="30" viewBox="0 0 50 50" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><circle cx="25" cy="25" r="23.25" stroke="currentColor" stroke-width="3.5"/><circle cx="25" cy="19.5" r="7.2" stroke="currentColor" stroke-width="3.5"/><path d="M11.6581 41.8744C11.8349 39.5233 12.7279 37.8651 13.8837 36.6628C15.1698 35.3233 16.8605 34.4744 18.4698 33.9721C18.5489 33.9535 18.6314 33.9559 18.7093 33.9791C18.8889 34.0281 19.0588 34.1075 19.2116 34.214C20.3767 35 22.407 36.0465 25 36.0465C27.593 36.0465 29.6233 35 30.7884 34.214C30.9413 34.1083 31.1112 34.0297 31.2907 33.9814C31.3684 33.9574 31.4509 33.9542 31.5302 33.9721C33.1395 34.4744 34.8302 35.3233 36.1163 36.6628C37.2721 37.8651 38.1628 39.5233 38.3419 41.8744" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Admin 1</span></a>
    </header>

    <main class="admin-main">
        <div class="admin-content">
            <div class="admin-page-heading">
                <div>
                    <h1>Data Wisata</h1>
                    <p>kelola semua data destinasi wisata</p>
                </div>
                <a class="btn admin-add-button" href="<?= e($pageConfig['formUrl']) ?>">
                    <i class="bi bi-plus-circle"></i><span>Tambah wisata</span>
                </a>
            </div>

            <div class="admin-filters" role="search">
                <label class="filter-search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input id="searchInput" type="search" placeholder="Cari nama wisata..." aria-label="Cari nama wisata">
                </label>
                <div class="filter-dropdown" data-filter="region">
                    <button type="button" class="filter-dropdown-trigger" id="regionFilterTrigger" aria-haspopup="listbox" aria-expanded="false">Semua Wilayah <i class="bi bi-chevron-down"></i></button>
                    <div class="filter-dropdown-menu" id="regionFilterMenu" role="listbox" aria-label="Pilih wilayah"></div>
                    <select id="regionFilter" class="form-select filter-native-select" aria-label="Filter wilayah" tabindex="-1"><option value="">Semua Wilayah</option></select>
                </div>
                <div class="filter-dropdown" data-filter="category">
                    <button type="button" class="filter-dropdown-trigger" id="categoryFilterTrigger" aria-haspopup="listbox" aria-expanded="false">Semua Kategori <i class="bi bi-chevron-down"></i></button>
                    <div class="filter-dropdown-menu" id="categoryFilterMenu" role="listbox" aria-label="Pilih kategori"></div>
                    <select id="categoryFilter" class="form-select filter-native-select" aria-label="Filter kategori" tabindex="-1"><option value="">Semua Kategori</option></select>
                </div>
                <button id="searchButton" class="btn admin-search-button" type="button" data-api-url="<?= e($pageConfig['apiDestinationsUrl']) ?>" data-api-method="GET"><i class="bi bi-search"></i><span>Cari</span></button>
            </div>

            <div id="pageMessage" class="alert admin-alert d-none" role="status"></div>
            <section id="destinationStatePanel" class="destination-state-panel d-none" aria-live="polite"></section>
            <div class="table-responsive admin-table-wrap" id="destinationTableWrap">
                <table class="table admin-table align-middle mb-0">
                    <colgroup>
                        <col style="width:3.4%"><col style="width:6.7%"><col style="width:9%"><col style="width:8%">
                        <col style="width:9.2%"><col style="width:17.5%"><col style="width:7.8%"><col style="width:8.9%">
                        <col style="width:8%"><col style="width:6.3%"><col style="width:6.4%"><col style="width:8.8%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th scope="col">No</th>
                            <th scope="col">Foto</th>
                            <th scope="col">Nama wisata</th>
                            <th scope="col">wilayah</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Deskripsi</th>
                            <th scope="col">Harga Tiket<br>masuk</th>
                            <th scope="col">Hari Operasional</th>
                            <th scope="col">Jam Operasional</th>
                            <th scope="col">Rating</th>
                            <th scope="col">Lokasi</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="destinationRows">
                        <tr><td class="table-state" colspan="12"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Memuat data wisata...</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="admin-table-footer destination-table-footer" id="destinationTableFooter">
                <p id="resultSummary" class="mb-0" aria-live="polite"></p>
                <nav aria-label="Halaman data wisata"><ul id="paginationLinks" class="pagination pagination-sm mb-0"></ul></nav>
                <div class="destination-range-control">
                    <button type="button" id="destinationRangeOpen" class="destination-range-open" aria-expanded="false">Pilih rentang baris <i class="bi bi-chevron-down"></i></button>
                    <div class="destination-range-modal" id="destinationRangeModal" aria-hidden="true">
                        <section class="destination-range-dialog" role="dialog" aria-modal="false" aria-labelledby="destinationRangeTitle">
                            <h2 id="destinationRangeTitle">Pilih rentang baris</h2>
                            <p>Masukkan rentang baris yang ingin ditampilkan.</p>
                            <div class="destination-range-fields">
                                <label for="destinationRangeStart">Dari baris<input type="number" id="destinationRangeStart" min="1" value="1"></label>
                                <span>—</span>
                                <label for="destinationRangeEnd">Sampai baris<input type="number" id="destinationRangeEnd" min="1" value="10"></label>
                            </div>
                            <small id="destinationRangeError" role="alert"></small>
                            <div class="destination-range-actions"><button type="button" id="destinationRangeCancel">Batal</button><button type="button" id="destinationRangeApply">Terapkan</button></div>
                        </section>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <div class="admin-sidebar-backdrop" id="sidebarBackdrop"></div>
    <div class="destination-detail-backdrop" id="destinationDetailModal" aria-hidden="true">
        <section class="destination-detail-dialog" role="dialog" aria-modal="true" aria-labelledby="destinationDetailTitle">
            <button type="button" class="destination-detail-close" id="destinationDetailClose" aria-label="Tutup detail"><i class="bi bi-x-lg"></i></button>
            <h2 id="destinationDetailTitle">Detail Data Wisata</h2>
            <div class="destination-detail-top">
                <img id="detailPhoto" src="" alt="Foto destinasi wisata">
                <div class="destination-detail-intro"><h3 id="detailName"></h3><div class="destination-detail-rating" id="detailRating"></div><div class="destination-detail-region"><span class="destination-detail-pin" aria-hidden="true"><img src="../assets/icons/location-map-pin.png" alt="" width="25" height="25"></span><span id="detailRegion"></span></div><p id="detailDescription"></p></div>
            </div>
            <hr>
            <h3 class="destination-detail-section-title">Informasi wisata</h3>
            <div class="destination-detail-info-grid"><div><h4><i class="bi bi-ticket-perforated-fill"></i> Harga</h4><p id="detailPrice"></p></div><div><h4><i class="bi bi-alarm"></i> Jam Operasional</h4><p id="detailOperating"></p></div></div>
            <hr>
            <h3 class="destination-detail-section-title">Fasilitas</h3><div class="destination-detail-facilities" id="detailFacilities"></div>
        </section>
    </div>

    <div class="wisata-popup-backdrop" id="wisataPopup" role="dialog" aria-modal="true" aria-labelledby="wisataPopupTitle" aria-hidden="true">
        <div class="wisata-popup">
            <div class="wisata-popup-icon" id="wisataPopupIcon" aria-hidden="true">×</div>
            <h2 class="wisata-popup-title" id="wisataPopupTitle">Gagal di Hapus !</h2>
            <p class="wisata-popup-description" id="wisataPopupText">Data wisata gagal dihapus dari data wisata</p>
            <div class="wisata-popup-actions" id="wisataPopupActions">
                <button class="wisata-popup-button" type="button" id="wisataPopupPrimary">Coba Lagi</button>
            </div>
        </div>
    </div>

    <script>
        window.adminWisataConfig = <?= json_encode($pageConfig, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../Js/admin-data-wisata.js?v=20261204-v24-description-preview"></script>
<script src="../Js/admin-username.js?v=20261207-profile-photo-topbar"></script>
<script src="../Js/server-health.js?v=20261204-server-health"></script>
<?php $chatWidgetRole = 'admin'; require __DIR__ . '/../chat-widget.php'; ?>
</body>
</html>
