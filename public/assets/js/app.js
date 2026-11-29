/**
 * assets/js/app.js
 * JavaScript global: toggle sidebar (desktop collapse & mobile overlay),
 * polling notifikasi alert di navbar, dan util fetch AJAX bersama.
 */

(function () {
    'use strict';

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    if (csrfToken && typeof window.fetch === 'function') {
        const originalFetch = window.fetch.bind(window);
        window.fetch = function (input, init = {}) {
            const headers = new Headers(init.headers || {});
            if (!headers.has('X-CSRF-TOKEN')) {
                headers.set('X-CSRF-TOKEN', csrfToken);
            }
            if (!headers.has('X-Requested-With')) {
                headers.set('X-Requested-With', 'XMLHttpRequest');
            }
            return originalFetch(input, { ...init, headers });
        };
    }

    const wrapper = document.querySelector('.app-wrapper');
    const desktopToggle = document.getElementById('sidebarDesktopToggle');
    const mobileToggle = document.getElementById('sidebarMobileToggle');

    if (desktopToggle) {
        desktopToggle.addEventListener('click', function () {
            wrapper.classList.toggle('sidebar-collapsed');
            localStorage.setItem('edmms_sidebar_collapsed', wrapper.classList.contains('sidebar-collapsed') ? '1' : '0');
        });

        if (localStorage.getItem('edmms_sidebar_collapsed') === '1') {
            wrapper.classList.add('sidebar-collapsed');
        }

        document.querySelectorAll('.sidebar-dark a[data-bs-toggle="collapse"]').forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                if (wrapper.classList.contains('sidebar-collapsed')) {
                    wrapper.classList.remove('sidebar-collapsed');
                    localStorage.setItem('edmms_sidebar_collapsed', '0');
                }
            });
        });
    }

    if (mobileToggle) {
        mobileToggle.addEventListener('click', function () {
            wrapper.classList.toggle('sidebar-mobile-open');
        });

        document.addEventListener('click', function (e) {
            const isSidebar = e.target.closest('.sidebar-dark');
            const isToggle = e.target.closest('#sidebarMobileToggle');
            if (!isSidebar && !isToggle && wrapper.classList.contains('sidebar-mobile-open')) {
                wrapper.classList.remove('sidebar-mobile-open');
            }
        });
    }

    /**
     * Util fetch JSON dengan error handling standar.
     * @param {string} url
     * @param {object} options
     * @returns {Promise<any>}
     */
    window.edmmsFetch = async function (url, options = {}) {
        const response = await fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            ...options,
        });
        const data = await response.json();
        if (!response.ok || data.success === false) {
            throw new Error(data.message || 'Terjadi kesalahan pada server.');
        }
        return data;
    };

    /**
     * Polling ringkasan alert aktif untuk badge lonceng di navbar.
     */
    function loadNavbarAlerts() {
        const badge = document.getElementById('navbarAlertBadge');
        const sidebarBadge = document.getElementById('sidebarAlertCount');
        const list = document.getElementById('navbarAlertList');

        if (!badge || !list) {
            return;
        }

        window.edmmsFetch(window.edmmsBaseUrl + '/ajax/dashboard?action=alerts_summary')
            .then(function (res) {
                const alerts = res.data.alerts || [];
                const total = res.data.total || 0;

                if (total > 0) {
                    badge.textContent = total > 99 ? '99+' : total;
                    badge.classList.remove('d-none');
                    if (sidebarBadge) {
                        sidebarBadge.textContent = total > 99 ? '99+' : total;
                        sidebarBadge.classList.remove('d-none');
                    }
                } else {
                    badge.classList.add('d-none');
                    if (sidebarBadge) {
                        sidebarBadge.classList.add('d-none');
                    }
                }

                if (alerts.length === 0) {
                    list.innerHTML = '<div class="dropdown-item text-muted small text-center py-3">Tidak ada alert aktif</div>';
                    return;
                }

                list.innerHTML = alerts.map(function (a) {
                    return '<a href="' + window.edmmsBaseUrl + '/alerts" class="dropdown-item small border-bottom py-2">' +
                        '<div class="fw-semibold">' + escapeHtml(a.hostname) + '</div>' +
                        '<div class="text-muted">' + escapeHtml(a.message) + '</div>' +
                        '</a>';
                }).join('');
            })
            .catch(function () {
                list.innerHTML = '<div class="dropdown-item text-muted small text-center py-3">Gagal memuat notifikasi</div>';
            });
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    window.edmmsEscapeHtml = escapeHtml;

    if (document.getElementById('navbarAlertBadge')) {
        loadNavbarAlerts();
        setInterval(loadNavbarAlerts, 30000);
    }

    /**
     * Aktifkan pencarian (Select2) pada semua dropdown "Pilih Device".
     */
    function initSearchableDeviceSelects() {
        if (typeof window.jQuery === 'undefined' || typeof window.jQuery.fn.select2 === 'undefined') {
            return;
        }

        const selectors = [
            '#historyDeviceId',
            '#hardwareDeviceId',
            '#softwareDeviceId',
            '#commandDeviceId',
            'select[data-searchable-device="1"]',
        ].join(', ');

        document.querySelectorAll(selectors).forEach(function (selectEl) {
            const $el = window.jQuery(selectEl);
            if ($el.data('select2')) {
                return;
            }

            $el.select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Cari & pilih device...',
                language: {
                    noResults: function () {
                        return 'Device tidak ditemukan';
                    },
                    searching: function () {
                        return 'Mencari...';
                    },
                },
            });

            // Bridge Select2 selection back to native 'change' listeners
            $el.on('select2:select select2:clear', function () {
                selectEl.dispatchEvent(new Event('change', { bubbles: true }));
            });

            // Refresh Select2 label when options are populated asynchronously
            const observer = new MutationObserver(function () {
                $el.trigger('change.select2');
            });
            observer.observe(selectEl, { childList: true });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSearchableDeviceSelects);
    } else {
        initSearchableDeviceSelects();
    }
})();
