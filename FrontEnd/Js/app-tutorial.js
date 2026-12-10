(() => {
    const userId = Number(window.exploreMajakuTutorialConfig?.userId);
    if (!Number.isInteger(userId) || userId < 1) return;

    const prefix = `explore-majaku-tour-${userId}`;
    const keys = {
        eligible: `${prefix}-eligible`,
        active: `${prefix}-active`,
        step: `${prefix}-step`,
        pending: `${prefix}-pending`,
        finishUrl: `${prefix}-next-url`
    };
    let storageWarningShown = false;
    const warnStorageUnavailable = () => {
        if (storageWarningShown) return;
        console.warn('Penyimpanan browser tidak tersedia; progres tutorial tidak dapat disimpan.');
        storageWarningShown = true;
    };
    const getStorage = name => {
        try {
            return window[name];
        } catch (error) {
            warnStorageUnavailable();
            return null;
        }
    };
    const sessionStore = getStorage('sessionStorage');
    const localStore = getStorage('localStorage');
    const routeKeys = {
        home: `${prefix}-home-url`,
        search: `${prefix}-search-url`,
        category: `${prefix}-category-url`,
        detail: `${prefix}-detail-url`,
        profile: `${prefix}-profile-url`
    };
    const steps = [
        {
            page: 'home',
            targets: ['#searchInput'],
            title: 'Mulai dari pencarian',
            description: 'Ketik nama wisata atau lokasi. Saran akan muncul setelah minimal dua huruf.'
        },
        {
            page: 'home',
            targets: ['.category-dropdown > summary'],
            title: 'Jelajahi kategori',
            description: 'Pilih kategori untuk menemukan wisata alam, curug, kuliner, atau sejarah.'
        },
        {
            page: 'search',
            targets: ['.search-header .search-box', '.filter-sidebar'],
            title: 'Saring hasil pencarian',
            description: 'Cari lagi atau gunakan filter untuk menyempitkan pilihan destinasi.'
        },
        {
            page: 'category',
            targets: ['.category-content .destination-grid .destination-card', '.category-content h2'],
            title: 'Pilih destinasi',
            description: 'Buka kartu wisata untuk melihat informasi lengkap, foto, lokasi, dan ulasan.'
        },
        {
            page: 'detail',
            targets: ['#tombol-favorit'],
            title: 'Simpan wisata favorit',
            description: 'Tekan tombol ini agar destinasi mudah ditemukan kembali di profilmu.'
        },
        {
            page: 'detail',
            targets: ['#tombol-ulasan'],
            title: 'Baca dan tulis ulasan',
            description: 'Lihat pengalaman pengunjung lain, lalu beri rating dan ulasan setelah berkunjung.'
        },
        {
            page: 'profile',
            targets: ['#judul-favorit'],
            title: 'Temukan favoritmu lagi',
            description: 'Profil menyimpan destinasi favorit dan membantu mengelola akunmu.'
        }
    ];

    const safeGet = (storage, key) => {
        try {
            return storage.getItem(key);
        } catch (error) {
            warnStorageUnavailable();
            return null;
        }
    };
    const safeSet = (storage, key, value) => {
        try {
            storage.setItem(key, value);
            return true;
        } catch (error) {
            warnStorageUnavailable();
            return false;
        }
    };
    const safeRemove = (storage, key) => {
        try {
            storage.removeItem(key);
        } catch (error) {
            warnStorageUnavailable();
        }
    };

    const styleLink = document.createElement('link');
    styleLink.rel = 'stylesheet';
    styleLink.href = `${new URL('../CSS/app-tutorial.css', document.currentScript.src).href}?v=app-tour-2`;
    document.head.append(styleLink);

    const layer = document.createElement('div');
    layer.className = 'app-tour-layer';
    layer.id = 'app-tour-layer';
    layer.hidden = true;
    layer.innerHTML = `
        <div class="app-tour-dim app-tour-dim--top" aria-hidden="true"></div>
        <div class="app-tour-dim app-tour-dim--right" aria-hidden="true"></div>
        <div class="app-tour-dim app-tour-dim--bottom" aria-hidden="true"></div>
        <div class="app-tour-dim app-tour-dim--left" aria-hidden="true"></div>
        <div class="app-tour-spotlight" aria-hidden="true"></div>
        <section class="app-tour-panel" role="dialog" aria-modal="true"
            aria-labelledby="app-tour-title" aria-describedby="app-tour-description">
            <p class="app-tour-count" id="app-tour-count" aria-live="polite"></p>
            <div class="app-tour-progress" aria-hidden="true"><span></span></div>
            <h2 id="app-tour-title"></h2>
            <p class="app-tour-description" id="app-tour-description"></p>
            <div class="app-tour-actions">
                <button class="app-tour-button app-tour-button--skip" type="button">Lewati</button>
                <div class="app-tour-actions__navigation">
                    <button class="app-tour-button app-tour-button--back" type="button">Kembali</button>
                    <button class="app-tour-button app-tour-button--next" type="button">Lanjut</button>
                </div>
            </div>
        </section>`;
    document.body.append(layer);

    const helpButton = document.createElement('button');
    helpButton.className = 'app-tour-help';
    helpButton.type = 'button';
    helpButton.setAttribute('aria-label', 'Buka tutorial aplikasi');
    helpButton.innerHTML = '<span aria-hidden="true">?</span><span>Panduan</span>';
    helpButton.hidden = true;
    document.body.append(helpButton);

    const spotlight = layer.querySelector('.app-tour-spotlight');
    const panel = layer.querySelector('.app-tour-panel');
    const count = layer.querySelector('.app-tour-count');
    const progress = layer.querySelector('.app-tour-progress span');
    const title = layer.querySelector('#app-tour-title');
    const description = layer.querySelector('#app-tour-description');
    const backButton = layer.querySelector('.app-tour-button--back');
    const nextButton = layer.querySelector('.app-tour-button--next');
    const skipButton = layer.querySelector('.app-tour-button--skip');
    let activeIndex = 0;
    let activeTarget = null;
    let renderTimer = 0;

    function currentPage() {
        const body = document.body;
        if (body.classList.contains('home-page')) return 'home';
        if (body.classList.contains('category-page')) return 'category';
        if (body.classList.contains('halaman-detail')) return 'detail';
        if (body.classList.contains('halaman-profil')) return 'profile';
        if (body.classList.contains('site-public-page')) return 'search';
        return 'other';
    }

    function saveRoute(key, value) {
        if (value) safeSet(sessionStore, routeKeys[key], value);
    }

    function rememberRoutes() {
        const page = currentPage();
        const homeLink = document.querySelector('.ep-menu__beranda, .ep-logo');
        const searchForm = page === 'home'
            ? document.querySelector('#searchForm')
            : (page === 'search' ? document.querySelector('.search-header form') : null);
        const categoryLink = document.querySelector('.category-dropdown .category-menu a');
        const detailLink = document.querySelector(
            '.category-content .destination-grid .destination-card, .destination-grid .destination-card, .home-carousel__link'
        );
        const profileLink = document.querySelector(
            '.ep-aksi .ep-ikon--profil, #navbar-profil, a[aria-label="Profil"]'
        );

        if (homeLink) saveRoute('home', homeLink.href);
        if (searchForm) saveRoute('search', searchForm.action);
        if (categoryLink) saveRoute('category', categoryLink.href);
        if (detailLink) saveRoute('detail', detailLink.href);
        if (profileLink) saveRoute('profile', profileLink.href);
    }

    function getRoute(page) {
        const stored = safeGet(sessionStore, routeKeys[page]);
        if (stored) return stored;
        rememberRoutes();
        return safeGet(sessionStore, routeKeys[page]);
    }

    function findTarget(index) {
        for (const selector of steps[index].targets) {
            const element = document.querySelector(selector);
            if (element && element.getClientRects().length > 0) return element;
        }
        return null;
    }

    function updateSpotlight(element) {
        const viewportWidth = document.documentElement.clientWidth;
        const viewportHeight = window.innerHeight;
        const top = layer.querySelector('.app-tour-dim--top');
        const right = layer.querySelector('.app-tour-dim--right');
        const bottom = layer.querySelector('.app-tour-dim--bottom');
        const left = layer.querySelector('.app-tour-dim--left');

        if (!element) {
            top.style.cssText = `inset:0 auto auto 0;width:${viewportWidth}px;height:${viewportHeight}px`;
            right.style.cssText = 'display:none';
            bottom.style.cssText = 'display:none';
            left.style.cssText = 'display:none';
            spotlight.hidden = true;
            return;
        }

        const rect = element.getBoundingClientRect();
        const margin = 8;
        const x1 = Math.max(0, rect.left - margin);
        const y1 = Math.max(0, rect.top - margin);
        const x2 = Math.min(viewportWidth, rect.right + margin);
        const y2 = Math.min(viewportHeight, rect.bottom + margin);
        const width = Math.max(0, x2 - x1);
        const height = Math.max(0, y2 - y1);

        top.style.cssText = `inset:0 auto auto 0;width:${viewportWidth}px;height:${y1}px`;
        right.style.cssText = `inset:${y1}px 0 auto ${x2}px;width:${Math.max(0, viewportWidth - x2)}px;height:${height}px`;
        bottom.style.cssText = `inset:${y2}px auto 0 0;width:${viewportWidth}px;height:${Math.max(0, viewportHeight - y2)}px`;
        left.style.cssText = `inset:${y1}px auto auto 0;width:${x1}px;height:${height}px`;
        [right, bottom, left].forEach(dim => { dim.style.display = ''; });

        spotlight.hidden = false;
        spotlight.style.cssText = `inset:${y1}px auto auto ${x1}px;width:${width}px;height:${height}px`;
    }

    function closeTour(continueToRecommendation) {
        window.clearTimeout(renderTimer);
        layer.hidden = true;
        helpButton.hidden = safeGet(localStore, keys.eligible) !== '1';
        document.documentElement.classList.remove('app-tour-open');
        safeRemove(sessionStore, keys.active);
        safeRemove(sessionStore, keys.step);
        safeRemove(sessionStore, keys.pending);
        activeTarget = null;
        updateSpotlight(null);

        const nextUrl = safeGet(sessionStore, keys.finishUrl);
        safeRemove(sessionStore, keys.finishUrl);
        Object.values(routeKeys).forEach(key => safeRemove(sessionStore, key));
        if (continueToRecommendation && nextUrl) {
            window.location.assign(nextUrl);
        }
    }

    function renderStep(index) {
        activeIndex = index;
        const step = steps[index];
        const target = findTarget(index);
        activeTarget = target;
        document.documentElement.classList.remove('app-tour-open');
        if (target) {
            target.scrollIntoView({
                behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                block: 'center',
                inline: 'nearest'
            });
        }

        window.clearTimeout(renderTimer);
        renderTimer = window.setTimeout(() => {
            layer.hidden = false;
            helpButton.hidden = true;
            document.documentElement.classList.add('app-tour-open');
            count.textContent = `LANGKAH ${index + 1} DARI ${steps.length}`;
            progress.style.width = `${((index + 1) / steps.length) * 100}%`;
            title.textContent = step.title;
            description.textContent = step.description;
            backButton.hidden = index === 0;
            nextButton.textContent = index === steps.length - 1 ? 'Selesai' : 'Lanjut';
            updateSpotlight(target);
            nextButton.focus();
        }, target ? 240 : 0);
    }

    function navigateToStep(index) {
        if (index < 0 || index >= steps.length) {
            closeTour(true);
            return;
        }

        rememberRoutes();
        safeSet(sessionStore, keys.step, String(index));
        const destinationPage = steps[index].page;
        if (destinationPage === currentPage()) {
            renderStep(index);
            return;
        }

        const url = getRoute(destinationPage);
        if (!url) {
            navigateToStep(index + 1);
            return;
        }

        window.location.assign(url);
    }

    function startTour(fromHelp) {
        rememberRoutes();
        safeSet(localStore, keys.eligible, '1');
        safeSet(sessionStore, keys.active, '1');
        safeSet(sessionStore, keys.step, '0');
        if (fromHelp) safeRemove(sessionStore, keys.finishUrl);

        const homeUrl = getRoute('home');
        if (currentPage() !== 'home' && homeUrl) {
            window.location.assign(homeUrl);
            return;
        }
        renderStep(0);
    }

    function onKeydown(event) {
        if (layer.hidden) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            closeTour(true);
            return;
        }
        if (event.key !== 'Tab') return;

        const focusable = Array.from(
            panel.querySelectorAll('button:not([disabled]):not([hidden])')
        );
        if (!focusable.length) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    function repositionSpotlight() {
        if (!layer.hidden) updateSpotlight(activeTarget);
    }

    helpButton.addEventListener('click', () => startTour(true));
    nextButton.addEventListener('click', () => {
        if (activeIndex === steps.length - 1) {
            closeTour(true);
        } else {
            navigateToStep(activeIndex + 1);
        }
    });
    backButton.addEventListener('click', () => navigateToStep(activeIndex - 1));
    skipButton.addEventListener('click', () => closeTour(true));
    document.addEventListener('keydown', onKeydown);
    window.addEventListener('resize', repositionSpotlight);
    window.addEventListener('scroll', repositionSpotlight, true);

    rememberRoutes();

    if (safeGet(sessionStore, keys.pending) === '1') {
        safeSet(localStore, keys.eligible, '1');
        safeSet(sessionStore, keys.active, '1');
        safeSet(sessionStore, keys.step, '0');
        safeRemove(sessionStore, keys.pending);
    }

    if (safeGet(localStore, keys.eligible) === '1') {
        helpButton.hidden = false;
    }

    if (safeGet(sessionStore, keys.active) === '1') {
        const savedStep = Number.parseInt(safeGet(sessionStore, keys.step) || '0', 10);
        const step = Number.isInteger(savedStep) ? savedStep : 0;
        if (steps[step] && steps[step].page !== currentPage()) {
            navigateToStep(step);
        } else if (steps[step]) {
            renderStep(step);
        } else {
            closeTour(true);
        }
    }
})();
