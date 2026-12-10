(function () {
    'use strict';

    const tokenKey = 'admin_token';

    function getToken() {
        try {
            const token = localStorage.getItem(tokenKey) || sessionStorage.getItem(tokenKey);
            if (token) return token;
        } catch (error) {}
        const entry = document.cookie.split('; ').find(function (item) {
            return item.indexOf(tokenKey + '=') === 0;
        });
        return entry ? decodeURIComponent(entry.slice(tokenKey.length + 1)) : '';
    }

    function appBasePath() {
        const path = window.location.pathname.replace(/\\/g, '/');
        const marker = path.indexOf('/FrontEnd/');
        return marker >= 0 ? path.slice(0, marker) : '';
    }

    async function hydrateAdminUsername() {
        const token = getToken();
        if (!token) return;

        try {
            const response = await fetch(appBasePath() + '/api/admin/profile', {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Authorization': 'Bearer ' + token,
                    'Accept': 'application/json'
                },
                cache: 'no-store'
            });
            if (!response.ok) return;
            const payload = await response.json();
            const username = String(payload && payload.data && payload.data.username || '').trim();
            if (!username) return;

            document.querySelectorAll('.admin-topbar__profile-link span, .form-topbar-admin span').forEach(function (element) {
                element.textContent = username;
            });

            const profileTopName = document.getElementById('profileTopName');
            if (profileTopName) profileTopName.textContent = username;

            const profileDisplayName = document.getElementById('profileDisplayName');
            if (profileDisplayName) profileDisplayName.textContent = username;

            const imageUrl = String(payload && payload.data && payload.data.image_url || '').trim();
            if (imageUrl) {
                document.querySelectorAll('.admin-topbar__profile-link, .form-topbar-admin').forEach(function (container) {
                    const svg = container.querySelector('.admin-shared-profile-svg');
                    const existingImg = container.querySelector('img.admin-profile-avatar-img');
                    if (existingImg) {
                        existingImg.src = imageUrl;
                    } else if (!container.querySelector('#adminNavbarProfilePhoto')) {
                        const img = document.createElement('img');
                        img.className = 'admin-profile-avatar-img';
                        img.src = imageUrl;
                        img.alt = 'Foto profil admin';
                        img.style.cssText = 'width:30px;height:30px;border-radius:50%;object-fit:cover;flex-shrink:0;';
                        if (svg) {
                            svg.style.display = 'none';
                            svg.insertAdjacentElement('afterend', img);
                        } else {
                            container.prepend(img);
                        }
                    }
                });
            }
        } catch (error) {
            // Do not block the admin page if profile data cannot be reached.
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', hydrateAdminUsername, { once: true });
    } else {
        hydrateAdminUsername();
    }
}());
