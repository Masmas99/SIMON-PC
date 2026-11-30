(function () {
    'use strict';

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {
                // Silent fail on non-HTTPS non-localhost origins
            });
        });
    }

    let deferredPrompt = null;

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredPrompt = event;
        document.querySelectorAll('.js-pwa-install-btn').forEach(function (btn) {
            btn.classList.remove('d-none');
        });
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        document.querySelectorAll('.js-pwa-install-btn').forEach(function (btn) {
            btn.classList.add('d-none');
        });
    });

    document.addEventListener('click', function (event) {
        const btn = event.target.closest('.js-pwa-install-btn');
        if (!btn || !deferredPrompt) {
            return;
        }
        deferredPrompt.prompt();
        deferredPrompt.userChoice.finally(function () {
            deferredPrompt = null;
            document.querySelectorAll('.js-pwa-install-btn').forEach(function (el) {
                el.classList.add('d-none');
            });
        });
    });
})();
