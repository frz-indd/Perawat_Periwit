(function () {
    'use strict';

    const config = window.adminWisataConfig;
    const tokenKey = 'admin_token';
    const pageSize = 10;
    const elements = {
        rows: document.getElementById('destinationRows'),
        statePanel: document.getElementById('destinationStatePanel'),
        tableWrap: document.getElementById('destinationTableWrap'),
        tableFooter: document.getElementById('destinationTableFooter'),
        summary: document.getElementById('resultSummary'),
        message: document.getElementById('pageMessage'),
        search: document.getElementById('searchInput'),
        searchButton: document.getElementById('searchButton'),
        region: document.getElementById('regionFilter'),
        category: document.getElementById('categoryFilter'),
        pagination: document.getElementById('paginationLinks'),
        sidebar: document.getElementById('adminSidebar'),
        backdrop: document.getElementById('sidebarBackdrop'),
        popup: document.getElementById('wisataPopup'),
        popupIcon: document.getElementById('wisataPopupIcon'),
        popupTitle: document.getElementById('wisataPopupTitle'),
        popupText: document.getElementById('wisataPopupText'),
        popupActions: document.getElementById('wisataPopupActions'),
        popupPrimary: document.getElementById('wisataPopupPrimary'),
        rangeOpen: document.getElementById('destinationRangeOpen'), rangeModal: document.getElementById('destinationRangeModal'),
        rangeStart: document.getElementById('destinationRangeStart'), rangeEnd: document.getElementById('destinationRangeEnd'),
        rangeError: document.getElementById('destinationRangeError'), rangeApply: document.getElementById('destinationRangeApply'), rangeCancel: document.getElementById('destinationRangeCancel'),
        detailModal: document.getElementById('destinationDetailModal'), detailClose: document.getElementById('destinationDetailClose')
    };
    const state = {
        page: 1,
        pageSize: pageSize, count: 0, total: 0, deleteId: null,
        rangeStart: 1, rangeEnd: 10, facilities: [], allRows: []
    };

    function closePopup() {
        elements.popup.classList.remove('is-visible');
        elements.popup.setAttribute('aria-hidden', 'true');
    }

    function showPopup(type, title, message, primaryLabel, onPrimary, confirmMode) {
        elements.popupIcon.className = 'wisata-popup-icon' + (type === 'success' ? ' is-success' : (confirmMode ? ' is-confirm' : ''));
        elements.popupIcon.innerHTML = type === 'success' ? '<i class="bi bi-check-lg"></i>' : (confirmMode ? '<i class="bi bi-trash-fill"></i>' : '×');
        elements.popupTitle.className = 'wisata-popup-title' + (type === 'success' || confirmMode ? ' is-' + (confirmMode ? 'confirm' : 'success') : '');
        elements.popupTitle.textContent = title;
        elements.popupText.textContent = message;
        elements.popupActions.innerHTML = '';
        if (confirmMode) {
            const yes = document.createElement('button');
            yes.type = 'button'; yes.className = 'wisata-popup-button'; yes.textContent = 'Ya, Hapus';
            yes.addEventListener('click', onPrimary);
            const cancel = document.createElement('button');
            cancel.type = 'button'; cancel.className = 'wisata-popup-button is-outline'; cancel.textContent = 'Batal';
            cancel.addEventListener('click', closePopup);
            elements.popupActions.append(yes, cancel);
        } else {
            const button = document.createElement('button');
            button.type = 'button'; button.className = 'wisata-popup-button'; button.textContent = primaryLabel || 'Coba Lagi';
            button.addEventListener('click', function () { closePopup(); if (onPrimary) onPrimary(); });
            elements.popupActions.appendChild(button);
        }
        elements.popup.classList.add('is-visible');
        elements.popup.setAttribute('aria-hidden', 'false');
    }

    elements.popup.addEventListener('click', function (event) { if (event.target === elements.popup) closePopup(); });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape') { closePopup(); closeRangeModal(); closeDetail(); } });

    function getToken() {
        try {
            const stored = window.localStorage.getItem(tokenKey)
                || window.sessionStorage.getItem(tokenKey);
            if (stored) return stored;
        } catch (storageError) {
            // The login cookie remains available when browser storage is disabled.
        }

        const cookie = document.cookie.split('; ').find(function (entry) {
            return entry.indexOf(tokenKey + '=') === 0;
        });
        return cookie ? decodeURIComponent(cookie.slice(tokenKey.length + 1)) : '';
    }

    const token = getToken();
    if (!token) {
        window.location.replace(config.loginUrl);
        return;
    }

    async function request(url, options) {
        const response = await fetch(url, Object.assign({}, options || {}, {
            headers: Object.assign({
                Authorization: 'Bearer ' + token
            }, options && options.headers ? options.headers : {})
        }));
        const payload = await response.json().catch(function () {
            throw new Error('Respons server tidak dapat dibaca.');
        });
        if (response.status === 401 || response.status === 403) {
            clearToken();
            window.location.replace(config.loginUrl + '?status=401');
            throw new Error('Sesi admin berakhir. Silakan login kembali.');
        }
        if (!response.ok || payload.status === 'error') {
            throw new Error(payload.message || 'Permintaan tidak dapat diproses.');
        }
        return payload;
    }

    function clearToken() {
        try {
            window.localStorage.removeItem(tokenKey);
            window.sessionStorage.removeItem(tokenKey);
        } catch (storageError) {
            // Clear the cookie below even when browser storage is unavailable.
        }
        document.cookie = tokenKey + '=; path=/; max-age=0; SameSite=Lax';
    }

    function showMessage(message, type) {
        elements.message.textContent = message;
        elements.message.className = 'alert admin-alert alert-' + (type || 'danger');
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[character];
        });
    }

    function imageUrl(filename) {
        if (!filename) return '';
        const value = String(filename).trim();
        if (/^https:\/\/(?:drive\.google\.com|lh[0-9]+\.googleusercontent\.com)\//i.test(value)) {
            return value;
        }
        const cleanPath = value.replace(/^\/+/, '');
        return config.uploadBaseUrl + cleanPath.split('/').map(encodeURIComponent).join('/');
    }

    function formatPrice(price) {
        if (price === null || price === undefined || price === '') return '-';
        const amount = Number(price);
        return Number.isFinite(amount)
            ? new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(amount)
            : '-';
    }

    // Tampilkan harga weekday/weekend dua baris jika kedua nilainya tersedia dari API.
    function ticketPriceCell(item) {
        const weekday = item.weekday_price ?? item.price_weekday ?? item.harga_weekday ?? item.harga_tiket_weekday;
        const weekend = item.weekend_price ?? item.price_weekend ?? item.harga_weekend ?? item.harga_tiket_weekend;
        if (weekday !== undefined && weekday !== null && weekday !== ''
            && weekend !== undefined && weekend !== null && weekend !== '') {
            return '<div class="destination-ticket-prices">'
                + '<div class="destination-ticket-price-row"><span>Weekday :</span><strong>' + formatPrice(weekday) + '</strong></div>'
                + '<div class="destination-ticket-price-row"><span>Weekend :</span><strong>' + formatPrice(weekend) + '</strong></div>'
                + '</div>';
        }
        return formatPrice(item.price);
    }

    function showTable() {
        elements.statePanel.classList.add('d-none');
        elements.tableWrap.classList.remove('d-none');
        elements.tableFooter.classList.remove('d-none');
    }

    function showState(kind, message) {
        elements.tableWrap.classList.add('d-none');
        elements.tableFooter.classList.add('d-none');
        elements.statePanel.classList.remove('d-none');
        elements.statePanel.classList.toggle('destination-state-panel--notfound', kind === 'notFound');
        const errorIcon = '<svg class="destination-state-svg destination-state-error-svg" width="118" height="118" viewBox="0 0 118 118" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="59" cy="59" r="56.5" stroke="#FF0000"/><path d="M31 31L87 87M87 31L31 87" stroke="#FF0000" stroke-width="6" stroke-linecap="square"/></svg>';
        const notFoundIcon = '<svg class="destination-state-svg destination-state-notfound-svg" width="118" height="118" viewBox="0 0 118 118" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M76.2093 68.8333H72.3251L70.9484 67.5058C75.9337 61.7242 78.6735 54.3425 78.6676 46.7083C78.6676 38.2325 75.3006 30.1037 69.3072 24.1104C63.3139 18.117 55.1851 14.75 46.7093 14.75C29.8943 14.75 16.1276 27.73 14.8984 44.25H24.8301C26.0593 33.1875 35.3026 24.5833 46.7093 24.5833C58.9518 24.5833 68.8343 34.4658 68.8343 46.7083C68.8343 58.9508 58.9518 68.8333 46.7093 68.8333C45.8734 68.8333 45.0868 68.6858 44.2509 68.5875V78.5192C45.0868 78.6175 45.8734 78.6667 46.7093 78.6667C54.6251 78.6667 61.9018 75.7658 67.5068 70.9475L68.8343 72.3242V76.2083L93.4176 100.743L100.743 93.4167L76.2093 68.8333Z" fill="#166C5C"/><path d="M31.8104 53.1982L19.6663 65.3424L7.52208 53.1982L4.03125 56.6891L16.1754 68.8332L4.03125 80.9774L7.52208 84.4682L19.6663 72.3241L31.8104 84.4682L35.3012 80.9774L23.1571 68.8332L35.3012 56.6891L31.8104 53.1982Z" fill="#166C5C"/></svg>';
        const states = {
            empty: { icon: '<i class="bi bi-geo-alt" aria-hidden="true"></i>', title: 'Belum ada data destinasi wisata', text: 'Silakan tambahkan destinasi wisata untuk mulai mengelola data.', action: '<a class="destination-state-button" href="' + escapeHtml(config.formUrl) + '">Tambah data wisata</a>' },
            error: { icon: errorIcon, title: 'Gagal Memuat data wisata', text: 'Maaf, Data Wisata gagal di muat.\nsilahkan coba kembali.', action: '<button class="destination-state-button" type="button" data-state-action="retry">Coba lagi</button>' },
            notFound: { icon: notFoundIcon, title: 'Data Wisata Tidak Di Temukan', text: 'Maaf, tidak ada data destinasi wisata yang\nsesuai dengan kata kunci pencarianmu', action: '<button class="destination-state-button" type="button" data-state-action="reset">Coba cari dengan kata lain</button>' }
        };
        const item = states[kind];
        elements.statePanel.innerHTML = '<div class="destination-state-content destination-state-' + kind + '">' + item.icon + '<h2>' + item.title + '</h2><p>' + escapeHtml(item.text) + '</p>' + item.action + '</div>';
    }

    function renderRows(destinations) {
        if (!destinations.length) {
            const hasFilter = Boolean(elements.search.value.trim() || elements.region.value || elements.category.value);
            showState(hasFilter ? 'notFound' : 'empty');
            return;
        }
        showTable();

        elements.rows.innerHTML = destinations.map(function (item, index) {
            const rowNumber = state.rangeStart + (state.page - 1) * Math.max(1, state.rangeEnd - state.rangeStart + 1) + index;
            const photo = imageUrl(item.image || item.image_url);
            const mapsUrl = item.maps_url && /^https?:\/\//i.test(item.maps_url)
                ? item.maps_url
                : '';
            const imageCell = photo
                ? '<img class="destination-photo" src="' + escapeHtml(photo) + '" alt="Foto ' + escapeHtml(item.name) + '" loading="lazy">'
                : '<span class="destination-photo d-grid place-items-center" aria-label="Foto tidak tersedia"><i class="bi bi-image"></i></span>';
            const locationCell = mapsUrl
                ? '<a class="destination-location" href="' + escapeHtml(mapsUrl) + '" target="_blank" rel="noopener noreferrer" aria-label="Buka lokasi ' + escapeHtml(item.name) + '"><img src="../assets/icons/location-map-pin.png" alt="" width="25" height="25"></a>'
                : '<span class="text-secondary" aria-label="Lokasi belum tersedia">-</span>';
            const categoryId = String(item.category_detail && item.category_detail.id || item.category_id || '');
            const categoryName = categoryTableLabel(categoryId, typeof item.category === 'string' ? item.category : (item.category && item.category.name) || '');
            const rating = Number(item.rating);
            const ratingCell = item.rating !== null && item.rating !== undefined && item.rating !== '' && Number.isFinite(rating)
                ? '<i class="bi bi-star-fill destination-rating-star" aria-hidden="true"></i> ' + rating.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })
                : '-';

            return '<tr>'
                + '<td>' + rowNumber + '</td>'
                + '<td>' + imageCell + '</td>'
                + '<td>' + escapeHtml(item.name || '-') + '</td>'
                + '<td>' + escapeHtml(normalizedRegion(item.region || item.kabupaten || '-') || '-') + '</td>'
                + '<td>' + escapeHtml(categoryName) + '</td>'
                + '<td class="destination-description-cell"><div class="destination-description-preview">' + escapeHtml(item.description || '-') + '</div></td>'
                + '<td class="destination-ticket-price-cell">' + ticketPriceCell(item) + '</td>'
                + '<td>' + escapeHtml(item.operating_days || '-') + '</td>'
                + '<td>' + escapeHtml(item.operating_hours || ((item.open_time || item.close_time) ? ((item.open_time || '-') + ' - ' + (item.close_time || '-')) : '-')) + '</td>'
                + '<td>' + ratingCell + '</td>'
                + '<td class="destination-location-cell">' + locationCell + '</td>'
                + '<td class="destination-actions-cell"><button class="destination-view" type="button" data-view-id="' + escapeHtml(item.id) + '" aria-label="Detail ' + escapeHtml(item.name) + '"><svg viewBox="0 0 30 30" width="30" height="30" aria-hidden="true"><rect x="0.5" y="0.5" width="29" height="29" rx="4.5" fill="#FFFFFF" stroke="#166C5C"/><path d="M5.83398 14.9998C7.52398 11.5398 10.994 9.1665 15.0007 9.1665C19.0073 9.1665 22.4773 11.5398 24.1673 14.9998C22.4773 18.4598 19.0073 20.8332 15.0007 20.8332C10.994 20.8332 7.52398 18.4598 5.83398 14.9998ZM15.0007 17.9165C15.3837 17.9165 15.7629 17.8411 16.1168 17.6945C16.4707 17.5479 16.7922 17.3331 17.063 17.0622C17.3339 16.7914 17.5487 16.4699 17.6953 16.116C17.8419 15.7621 17.9173 15.3829 17.9173 14.9998C17.9173 14.6168 17.8419 14.2375 17.6953 13.8837C17.5487 13.5298 17.3339 13.2083 17.063 12.9374C16.7922 12.6666 16.4707 12.4518 16.1168 12.3052C15.7629 12.1586 15.3837 12.0832 15.0007 12.0832C14.2271 12.0832 13.4852 12.3905 12.9383 12.9374C12.3913 13.4844 12.084 14.2263 12.084 14.9998C12.084 15.7734 12.3913 16.5153 12.9383 17.0622C13.4852 17.6092 14.2271 17.9165 15.0007 17.9165Z" fill="#166C5C" fill-rule="evenodd" clip-rule="evenodd"/></svg></button><a class="destination-edit" href="' + escapeHtml(config.formUrl) + '?id=' + encodeURIComponent(item.id) + '" aria-label="Edit ' + escapeHtml(item.name) + '"><svg viewBox="38 0 30 30" width="30" height="30" aria-hidden="true"><rect x="38.5" y="0.5" width="29" height="29" rx="4.5" fill="#FFFFFF" stroke="#166C5C"/><path opacity="0.2" d="M62.6267 9.2589L60.6047 11.2836C60.2524 11.6364 59.6812 11.6364 59.3289 11.2836L56.7264 8.67766C56.3741 8.32491 56.3741 7.75298 56.7264 7.40022L58.7485 5.37548C59.1007 5.02272 59.6719 5.02272 60.0242 5.37548L62.6267 7.98146C62.979 8.33421 62.979 8.90614 62.6267 9.2589Z" fill="white"/><path d="M49.2247 22.495C49.0352 22.6124 48.8187 22.6666 48.3948 22.7931L47.0326 23.2176L46.9975 23.2282C45.5868 23.6547 44.8916 23.8649 44.5158 23.4886C44.1346 23.107 44.3458 22.4113 44.764 21.0332L44.7864 20.9594L45.2014 19.6045C45.3277 19.1799 45.3998 18.9632 45.5081 18.7735C45.6253 18.5838 45.7877 18.4212 46.0944 18.105L57.8216 6.4165C58.435 5.80227 58.7417 5.49515 59.0845 5.35965C59.5131 5.18871 59.9909 5.18871 60.4196 5.35965C60.9025 5.63408 61.3306 5.99543 61.6825 6.42553C62.1079 6.776 62.4657 7.20155 62.7379 7.6811C62.9135 8.11564 62.9135 8.60149 62.7379 9.03603C62.4612 9.52035 62.0972 9.94912 61.6645 10.3006L49.8922 21.9079C49.5765 22.224 49.4141 22.3776 49.2247 22.495Z" fill="white" stroke="#166C5C" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M59.9776 11.8001L56.2249 8.04242" stroke="#166C5C" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></a>'
                + '<button class="destination-delete" type="button" data-delete-id="' + escapeHtml(item.id) + '" aria-label="Hapus ' + escapeHtml(item.name) + '"><svg viewBox="77 0 30 30" width="30" height="30" aria-hidden="true"><rect x="77.5" y="0.5" width="29" height="29" rx="4.5" fill="#FFFFFF" stroke="#166C5C"/><path d="M88.1729 7.34687V5.05095C88.1729 4.84798 88.2535 4.65332 88.3971 4.5098C88.5406 4.36627 88.7352 4.28564 88.9382 4.28564H95.0607C95.2636 4.28564 95.4583 4.36627 95.6018 4.5098C95.7453 4.65332 95.826 4.84798 95.826 5.05095V7.34687H101.948C102.151 7.34687 102.346 7.4275 102.49 7.57102C102.633 7.71455 102.714 7.9092 102.714 8.11218C102.714 8.31515 102.633 8.50981 102.49 8.65333C102.346 8.79685 102.151 8.87748 101.948 8.87748H82.0505C81.8475 8.87748 81.6528 8.79685 81.5093 8.65333C81.3658 8.50981 81.2852 8.31515 81.2852 8.11218C81.2852 7.9092 81.3658 7.71455 81.5093 7.57102C81.6528 7.4275 81.8475 7.34687 82.0505 7.34687H88.1729ZM89.7035 7.34687H94.2954V5.81626H89.7035V7.34687ZM84.3464 25.7142C84.1434 25.7142 83.9488 25.6336 83.8052 25.4901C83.6617 25.3465 83.5811 25.1519 83.5811 24.9489V8.87748H100.418V24.9489C100.418 25.1519 100.337 25.3465 100.194 25.4901C100.05 25.6336 99.8555 25.7142 99.6525 25.7142H84.3464ZM89.7035 21.1224C89.9065 21.1224 90.1012 21.0411 90.2447 20.8982C90.3882 20.7547 90.4688 20.56 90.4688 20.3571V12.704C90.4688 12.501 90.3882 12.3064 90.2447 12.1629C90.1012 12.0193 89.906 11.9387 89.7035 11.9387C89.5006 11.9387 89.3059 12.0193 89.1624 12.1629C89.0188 12.3064 88.9382 12.501 88.9382 12.704V20.3571C88.9382 20.56 89.0188 20.7547 89.1624 20.8982C89.3059 21.0411 89.5006 21.1224 89.7035 21.1224ZM94.2954 21.1224C94.4983 21.1224 94.693 21.0411 94.8365 20.8982C94.98 20.7547 95.0607 20.56 95.0607 20.3571V12.704C95.0607 12.501 94.98 12.3064 94.8365 12.1629C94.693 12.0193 94.4983 11.9387 94.2954 11.9387C94.0924 11.9387 93.8977 12.0193 93.7542 12.1629C93.6107 12.3064 93.5301 12.501 93.5301 12.704V20.3571C93.5301 20.56 93.6107 20.755 93.7542 20.8982C93.8977 21.0411 94.0924 21.1224 94.2954 21.1224Z" fill="#CC3636"/></svg></button></td>'
                + '</tr>';
        }).join('');
    }

    function updatePagination() {
        const rangeSize = Math.max(1, state.rangeEnd - state.rangeStart + 1);
        const available = Math.max(0, state.total - state.rangeStart + 1);
        const totalPages = Math.max(1, Math.ceil(available / rangeSize));
        state.page = Math.min(state.page, totalPages);
        const pages = [];
        for (let page = 1; page <= totalPages; page += 1) if (page === 1 || page === totalPages || Math.abs(page - state.page) <= 1) pages.push(page);
        const links = []; let previousPage = 0;
        pages.forEach(function (page) {
            if (previousPage && page - previousPage > 1) links.push('<li class="page-item page-item-ellipsis"><span class="page-link">...</span></li>');
            const active = page === state.page;
            links.push('<li class="page-item' + (active ? ' active' : '') + '"><button class="page-link" type="button" data-page="' + page + '"' + (active ? ' aria-current="page"' : '') + '>' + page + '</button></li>'); previousPage = page;
        });
        const first = state.count ? state.rangeStart + (state.page - 1) * rangeSize : 0;
        const last = state.count ? first + state.count - 1 : 0;
        elements.pagination.innerHTML = '<li class="page-item' + (state.page <= 1 ? ' disabled' : '') + '"><button class="page-link" type="button" data-page="' + (state.page - 1) + '" ' + (state.page <= 1 ? 'disabled' : '') + '><i class="bi bi-chevron-left"></i></button></li>' + links.join('') + '<li class="page-item' + (state.page >= totalPages ? ' disabled' : '') + '"><button class="page-link" type="button" data-page="' + (state.page + 1) + '" ' + (state.page >= totalPages ? 'disabled' : '') + '><i class="bi bi-chevron-right"></i></button></li>';
        elements.summary.textContent = 'Menampilkan ' + first + '-' + last + ' dari ' + state.total + ' wisata';
    }

    async function loadDestinations() {
        showTable();
        elements.rows.innerHTML = '<tr><td class="table-state" colspan="12"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Memuat data wisata...</td></tr>';
        elements.message.classList.add('d-none');
        const params = new URLSearchParams({
            page: '1',
            per_page: '1000',
            search: elements.search.value.trim(),
            kabupaten: elements.region.value,
            category: elements.category.value
        });

        try {
            const payload = await request(config.apiDestinationsUrl + '?' + params.toString());
            const destinations = Array.isArray(payload.data) ? payload.data : [];
            state.allRows = destinations;
            state.total = Number(payload.total ?? payload.total_data ?? destinations.length);
            state.rangeStart = Math.min(state.rangeStart, Math.max(1, state.total)); state.rangeEnd = Math.max(state.rangeStart, Math.min(state.rangeEnd, Math.max(1, state.total))); 
            const rangeSize = Math.max(1, state.rangeEnd - state.rangeStart + 1);
            const from = state.rangeStart - 1 + (state.page - 1) * rangeSize;
            const visible = destinations.slice(from, Math.min(from + rangeSize, state.total));
            state.count = visible.length;
            if (!Number.isFinite(state.total)) {
                state.total = destinations.length;
            }
            renderRows(visible);
            updatePagination();
        } catch (error) {
            if (error.message !== 'Sesi admin berakhir. Silakan login kembali.') {
                showState('error', error.message || 'Maaf, Data Wisata gagal di muat. Silahkan coba kembali.');
                elements.summary.textContent = '';
            }
        }
    }

    const CATEGORY_LABELS = {
        '1': 'Wisata Alam & Pegunungan',
        '4': 'Wisata Air & Curug',
        '3': 'Wisata Buatan & Kuliner',
        '2': 'Wisata Sejarah & Budaya'
    };

    function categoryLabel(id, fallback) {
        if (CATEGORY_LABELS[String(id)]) return CATEGORY_LABELS[String(id)];
        const value = String(fallback || '').toLocaleLowerCase('id-ID');
        if (value.includes('alam') || value.includes('gunung')) return CATEGORY_LABELS['1'];
        if (value.includes('air') || value.includes('curug')) return CATEGORY_LABELS['4'];
        if (value.includes('buatan') || value.includes('kuliner')) return CATEGORY_LABELS['3'];
        if (value.includes('sejarah') || value.includes('budaya')) return CATEGORY_LABELS['2'];
        return fallback || '-';
    }

    function categoryTableLabel(id, fallback) {
        const tableLabels = { '1': 'Alam & pegunungan', '4': 'Air & curug', '3': 'Buatan & kuliner', '2': 'Sejarah & budaya' };
        if (tableLabels[String(id)]) return tableLabels[String(id)];
        const value = String(fallback || '').toLocaleLowerCase('id-ID');
        if (value.includes('alam') || value.includes('gunung')) return tableLabels['1'];
        if (value.includes('air') || value.includes('curug')) return tableLabels['4'];
        if (value.includes('buatan') || value.includes('kuliner')) return tableLabels['3'];
        if (value.includes('sejarah') || value.includes('budaya')) return tableLabels['2'];
        return fallback || '-';
    }

    function normalizedRegion(value) {
        // Gunakan nama kabupaten/kota saja untuk sumber data yang mungkin
        // mengandung awalan administratif atau provinsi.
        return String(value || '')
            .replace(/\b(?:provinsi\s+)?jawa\s+barat\b/ig, '')
            .replace(/\b(?:kabupaten\s+)+/ig, '')
            .replace(/\s*,\s*/g, ' ')
            .replace(/\s+/g, ' ')
            .replace(/^[\s,–—-]+|[\s,–—-]+$/g, '')
            .trim();
    }

    function buildFilterDropdown(select, trigger, menu, options, placeholder) {
        select.innerHTML = '';
        options.forEach(function (item, index) {
            const option = document.createElement('option');
            option.value = String(item.value);
            option.textContent = item.label;
            select.appendChild(option);
        });
        function renderMenu() {
            menu.innerHTML = options.map(function (item) {
                return '<button type="button" role="option" aria-selected="false" class="filter-dropdown-option" data-value="' + escapeHtml(item.value) + '">' + escapeHtml(item.label) + '</button>';
            }).join('');
            const selected = options.find(function (item) { return String(item.value) === String(select.value); });
            trigger.innerHTML = escapeHtml(selected ? selected.label : placeholder) + ' <i class="bi bi-chevron-down"></i>';
        }
        function closeMenu() { menu.classList.remove('is-open'); trigger.setAttribute('aria-expanded', 'false'); }
        trigger.addEventListener('click', function () {
            const opening = !menu.classList.contains('is-open');
            document.querySelectorAll('.filter-dropdown-menu.is-open').forEach(function (opened) { opened.classList.remove('is-open'); });
            document.querySelectorAll('.filter-dropdown-trigger[aria-expanded="true"]').forEach(function (opened) { opened.setAttribute('aria-expanded', 'false'); });
            if (opening) { menu.classList.add('is-open'); trigger.setAttribute('aria-expanded', 'true'); }
        });
        menu.addEventListener('click', function (event) {
            const choice = event.target.closest('[data-value]');
            if (!choice) return;
            select.value = choice.dataset.value;
            renderMenu(); closeMenu();
            select.dispatchEvent(new Event('change', { bubbles: true }));
        });
        trigger.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' && !menu.classList.contains('is-open')) { event.preventDefault(); trigger.click(); menu.querySelector('button')?.focus(); }
            if (event.key === 'Escape') closeMenu();
        });
        menu.addEventListener('keydown', function (event) {
            const buttons = Array.from(menu.querySelectorAll('button'));
            const current = buttons.indexOf(document.activeElement);
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); const next = event.key === 'ArrowDown' ? Math.min(buttons.length - 1, current + 1) : Math.max(0, current - 1); buttons[next]?.focus(); }
            if (event.key === 'Enter' && document.activeElement.dataset.value !== undefined) document.activeElement.click();
            if (event.key === 'Escape') { closeMenu(); trigger.focus(); }
        });
        document.addEventListener('click', function (event) { if (!event.target.closest('.filter-dropdown')) closeMenu(); });
        renderMenu();
    }

    async function loadFilters() {
        const results = await Promise.all([request(config.apiCategoriesUrl), request(config.apiRegionsUrl)]);
        buildFilterDropdown(elements.category, document.getElementById('categoryFilterTrigger'), document.getElementById('categoryFilterMenu'), [
            { value: '', label: 'Semua Kategori' },
            { value: '1', label: 'Wisata Alam & Pegunungan' },
            { value: '4', label: 'Wisata Air & Curug' },
            { value: '3', label: 'Wisata Buatan & Kuliner' },
            { value: '2', label: 'Wisata Sejarah & Budaya' }
        ], 'Semua Kategori');

        const regions = Array.isArray(results[1].data) ? results[1].data : [];
        function actualRegion(target) {
            const match = regions.find(function (item) { return normalizedRegion(item.name).toLocaleLowerCase('id-ID') === target.toLocaleLowerCase('id-ID'); });
            return match ? match.name : target;
        }
        buildFilterDropdown(elements.region, document.getElementById('regionFilterTrigger'), document.getElementById('regionFilterMenu'), [
            { value: '', label: 'Semua Wilayah' },
            { value: actualRegion('Majalengka'), label: 'Majalengka' },
            { value: actualRegion('Kuningan'), label: 'Kuningan' }
        ], 'Semua Wilayah');
    }


    function openRangeModal() {
        elements.rangeStart.value = String(state.rangeStart); elements.rangeEnd.value = String(state.rangeEnd);
        elements.rangeError.textContent = ''; elements.rangeModal.classList.add('is-open'); elements.rangeModal.setAttribute('aria-hidden','false');
        elements.rangeOpen.setAttribute('aria-expanded','true'); elements.rangeOpen.querySelector('i').className='bi bi-chevron-up';
    }
    function closeRangeModal() {
        elements.rangeModal.classList.remove('is-open'); elements.rangeModal.setAttribute('aria-hidden','true');
        elements.rangeOpen.setAttribute('aria-expanded','false'); elements.rangeOpen.querySelector('i').className='bi bi-chevron-down';
    }
    function applyRange() {
        const from=Number(elements.rangeStart.value), to=Number(elements.rangeEnd.value);
        if(!Number.isInteger(from)||!Number.isInteger(to)||from<1||to<from){elements.rangeError.textContent='Masukkan rentang baris yang valid.';return;}
        if(from>state.total||to>state.total){elements.rangeError.textContent='Rentang baris tidak boleh melebihi jumlah data ('+state.total+').';return;}
        state.rangeStart=from;state.rangeEnd=to;state.page=1;closeRangeModal();
        const rangeSize=to-from+1;const visible=state.allRows.slice(from-1,Math.min(from-1+rangeSize,state.total));state.count=visible.length;renderRows(visible);updatePagination();
    }
    function facilityMarkup(codes) {
        const map={parking:['facility-parking.svg','Area Parkir'],toilet:['facility-toilet.svg','Toilet'],mosque:['facility-mosque.svg','Mushola'],camera:['facility-camera.svg','Spot Foto'],wifi:['facility-wifi.svg','WiFi']};
        const selected=String(codes||'').split(/[;,|]/).map(v=>v.trim()).filter(Boolean);
        return selected.length?selected.map(code=>map[code]?'<span class="destination-facility-chip"><img src="../assets/icons/'+map[code][0]+'" alt="">'+map[code][1]+'</span>':'').join(''):'<span class="destination-facility-empty">Belum tersedia</span>';
    }
    async function openDetail(id) {
        const item=state.allRows.find(row=>String(row.id)===String(id)); if(!item)return;
        const photo=imageUrl(item.image); const img=document.getElementById('detailPhoto');img.src=photo||'';img.style.display=photo?'block':'none';img.alt='Foto '+(item.name||'wisata');
        document.getElementById('detailName').textContent=item.name||'-';
        const rating=Number(item.rating);document.getElementById('detailRating').innerHTML=item.rating!==null&&item.rating!==''&&Number.isFinite(rating)?'<span>★ ★ ★</span> '+rating.toLocaleString('id-ID',{minimumFractionDigits:1,maximumFractionDigits:1})+' <small>(ulasan)</small>':'Belum ada rating';
        const regionName = normalizedRegion(item.region || item.kabupaten || '-'); document.getElementById('detailRegion').textContent = regionName && regionName !== '-' ? 'Kabupaten ' + regionName : '-';
        document.getElementById('detailDescription').textContent=item.description||'Deskripsi belum tersedia.';
        const detailWeekday = item.weekday_price ?? item.price_weekday ?? item.price;
        const detailWeekend = item.weekend_price ?? item.price_weekend ?? item.price;
        const detailPrice = document.getElementById('detailPrice');
        detailPrice.innerHTML = '<span class="destination-detail-price-line"><strong>Weekday</strong><span>Rp ' + formatPrice(detailWeekday) + ' / orang</span></span>'
            + '<span class="destination-detail-price-line"><strong>Weekend</strong><span>Rp ' + formatPrice(detailWeekend) + ' / orang</span></span>';
        document.getElementById('detailOperating').textContent='Hari: '+(item.operating_days||'-')+' | Pukul: '+(item.operating_hours||((item.open_time||'-')+' - '+(item.close_time||'-')));
        const facilityEl=document.getElementById('detailFacilities');facilityEl.innerHTML='<span class="destination-facility-empty">Memuat fasilitas...</span>';
        elements.detailModal.classList.add('is-visible');elements.detailModal.setAttribute('aria-hidden','false');
        try { const result=await request(config.apiFacilitiesUrl+'?id='+encodeURIComponent(id)); const facilityRows = Array.isArray(result.data) ? result.data : []; const destinationFacilities = Array.isArray(result.data) ? facilityRows.find(function (row) { return String(row.id) === String(id); }) : result.data; facilityEl.innerHTML=facilityMarkup(destinationFacilities ? destinationFacilities.icon_code : ''); }
        catch(error){facilityEl.innerHTML='<span class="destination-facility-empty">Belum tersedia</span>';}
    }
    function closeDetail(){elements.detailModal.classList.remove('is-visible');elements.detailModal.setAttribute('aria-hidden','true');}

    elements.statePanel.addEventListener('click', function (event) {
        const action = event.target.closest('[data-state-action]');
        if (!action) return;
        if (action.dataset.stateAction === 'retry') { loadDestinations(); }
        if (action.dataset.stateAction === 'reset') {
            elements.search.value = ''; elements.region.value = ''; elements.category.value = '';
            state.page = 1; state.rangeStart = 1; state.rangeEnd = 10; loadDestinations();
        }
    });

    elements.searchButton.addEventListener('click', function () {
        state.page = 1; state.rangeStart = 1; state.rangeEnd = 10;
        loadDestinations();
    });
    elements.search.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            state.page = 1; state.rangeStart = 1; state.rangeEnd = 10;
            loadDestinations();
        }
    });
    elements.region.addEventListener('change', function () {
        state.page = 1; state.rangeStart = 1; state.rangeEnd = 10;
        loadDestinations();
    });
    elements.category.addEventListener('change', function () {
        state.page = 1; state.rangeStart = 1; state.rangeEnd = 10;
        loadDestinations();
    });
    elements.rangeOpen.addEventListener('click', openRangeModal); elements.rangeCancel.addEventListener('click', closeRangeModal); elements.rangeApply.addEventListener('click', applyRange);
    elements.detailClose.addEventListener('click', closeDetail); elements.detailModal.addEventListener('click',function(event){if(event.target===elements.detailModal)closeDetail();});
    elements.pagination.addEventListener('click', function (event) {
        const button = event.target.closest('button[data-page]');
        if (!button || button.disabled) return;
        const page = Number(button.getAttribute('data-page'));
        if (Number.isInteger(page) && page > 0 && page !== state.page) {
            state.page = page;
            const rangeSize=Math.max(1,state.rangeEnd-state.rangeStart+1);const from=state.rangeStart-1+(state.page-1)*rangeSize;const visible=state.allRows.slice(from,Math.min(from+rangeSize,state.total));state.count=visible.length;renderRows(visible);updatePagination();
        }
    });
    elements.rows.addEventListener('click', function (event) {
        const view = event.target.closest('[data-view-id]'); if(view){openDetail(view.dataset.viewId);return;}
        const button = event.target.closest('[data-delete-id]');
        if (!button) return;
        state.deleteId = button.getAttribute('data-delete-id');
        const row = button.closest('tr');
        const destinationName = row && row.children[2] ? row.children[2].textContent.trim() : 'destinasi wisata';
        showPopup('confirm', 'Apakah Anda yakin ingin menghapus destinasi wisata ' + destinationName + '?', 'Tindakan ini tidak bisa dibatalkan', 'Ya, Hapus', deleteDestination, true);
    });

    async function deleteDestination() {
        if (!state.deleteId) return;
        const deleteActionButton = elements.popupActions.querySelector('.wisata-popup-button');
        if (deleteActionButton) deleteActionButton.disabled = true;
        try {
            await request(config.apiDestinationsUrl + '?id=' + encodeURIComponent(state.deleteId), {
                method: 'DELETE'
            });
            closePopup();
            if (state.count === 1 && state.page > 1) state.page -= 1;
            await loadDestinations();
            state.deleteId = null;
            showMessage('Destinasi wisata berhasil dihapus.', 'success');
        } catch (error) {
            showPopup('error', 'Gagal di Hapus !', 'Wisata ' + (document.querySelector('[data-delete-id="' + CSS.escape(String(state.deleteId)) + '"]')?.closest('tr')?.children[2]?.textContent || '') + ' gagal di hapus dari data wisata', 'Coba Lagi', deleteDestination, false);
        } finally {
            if (deleteActionButton) deleteActionButton.disabled = false;
        }
    }

    document.getElementById('logoutButton').addEventListener('click', logout);
    document.getElementById('mobileLogoutButton').addEventListener('click', logout);
    async function logout() {
        try {
            if (token) {
                await fetch(config.apiLogoutUrl, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
                });
            }
        } catch (error) {
            // Tetap bersihkan token lokal; token server akan kedaluwarsa sesuai exp.
        } finally {
            clearToken();
            window.location.replace(config.loginUrl);
        }
    }

    document.getElementById('sidebarCollapse').addEventListener('click', function () {
        document.body.classList.toggle('sidebar-collapsed');
    });
    document.getElementById('mobileMenuButton').addEventListener('click', function () {
        document.body.classList.toggle('mobile-sidebar-open');
    });
    elements.backdrop.addEventListener('click', function () {
        document.body.classList.remove('mobile-sidebar-open');
    });

    const resultStatus = new URLSearchParams(window.location.search).get('saved');
    if (resultStatus === 'created') {
        showPopup('success', 'Berhasil di simpan!', 'Wisata berhasil ditambahkan ke daftar data wisata', 'OK', function () {}, false);
        window.history.replaceState({}, document.title, window.location.pathname);
    } else if (resultStatus === 'updated') {
        showPopup('success', 'Perubahan Berhasil di simpan!', 'Data wisata berhasil diperbarui', 'OK', function () {}, false);
        window.history.replaceState({}, document.title, window.location.pathname);
    }

    loadFilters()
        .then(loadDestinations)
        .catch(function (error) {
            showState('error', 'Filter data wisata gagal dimuat. Silakan coba kembali.');
        });
}());
