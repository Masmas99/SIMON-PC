(function () {
    'use strict';

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {
                // Silent fail on non-HTTPS non-localhost origins
            });
        });
    }

    const DISMISS_KEY = 'simon_pc_pwa_dismissed';
    let deferredPrompt = null;
    let popupEl = null;

    function isStandalone() {
        return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    }

    function removePopup() {
        if (popupEl && popupEl.parentNode) {
            popupEl.parentNode.removeChild(popupEl);
        }
        popupEl = null;
    }

    function showInstallPopup() {
        if (popupEl || isStandalone() || sessionStorage.getItem(DISMISS_KEY) === '1') {
            return;
        }

        if (!document.getElementById('simonPwaPopupStyle')) {
            const style = document.createElement('style');
            style.id = 'simonPwaPopupStyle';
            style.textContent = `
                .simon-pwa-popup {
                    position: fixed;
                    right: 20px;
                    bottom: 20px;
                    z-index: 1085;
                    width: 320px;
                    max-width: calc(100vw - 28px);
                    background: #ffffff;
                    border: 1px solid rgba(255, 255, 255, 0.9);
                    border-radius: 22px;
                    padding: 1rem 1.1rem;
                    box-shadow: 12px 12px 26px rgba(148, 163, 184, 0.35), -8px -8px 20px rgba(255, 255, 255, 0.9);
                    display: flex;
                    align-items: center;
                    gap: 0.85rem;
                    font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
                    animation: simonPwaSlideUp 0.28s ease-out;
                }
                .simon-pwa-popup-icon {
                    width: 48px;
                    height: 48px;
                    border-radius: 14px;
                    flex-shrink: 0;
                    box-shadow: 4px 4px 10px rgba(148, 163, 184, 0.3), -4px -4px 10px #ffffff;
                }
                .simon-pwa-popup-body {
                    flex: 1;
                    min-width: 0;
                }
                .simon-pwa-popup-title {
                    font-size: 0.92rem;
                    font-weight: 800;
                    color: #0f172a;
                    margin: 0 0 2px;
                }
                .simon-pwa-popup-desc {
                    font-size: 0.78rem;
                    color: #64748b;
                    margin: 0 0 0.6rem;
                    line-height: 1.35;
                }
                .simon-pwa-popup-actions {
                    display: flex;
                    align-items: center;
                    gap: 0.5rem;
                }
                .simon-pwa-btn-install {
                    border: none;
                    border-radius: 12px;
                    padding: 0.42rem 0.9rem;
                    font-size: 0.8rem;
                    font-weight: 700;
                    color: #ffffff;
                    background: linear-gradient(135deg, #4f46e5, #2563eb);
                    box-shadow: 4px 4px 10px rgba(37, 99, 235, 0.3);
                    cursor: pointer;
                }
                .simon-pwa-btn-dismiss {
                    border: 1px solid #e2e8f0;
                    border-radius: 12px;
                    padding: 0.4rem 0.75rem;
                    font-size: 0.78rem;
                    font-weight: 600;
                    color: #64748b;
                    background: #f8fafc;
                    cursor: pointer;
                }
                @keyframes simonPwaSlideUp {
                    from { opacity: 0; transform: translateY(16px); }
                    to { opacity: 1; transform: translateY(0); }
                }
                @media (max-width: 480px) {
                    .simon-pwa-popup {
                        right: 14px;
                        left: 14px;
                        bottom: 14px;
                        width: auto;
                    }
                }
            `;
            document.head.appendChild(style);
        }

        popupEl = document.createElement('div');
        popupEl.className = 'simon-pwa-popup';
        popupEl.innerHTML = `
            <img src="/img/pwa-192.png" alt="SIMON-PC" class="simon-pwa-popup-icon">
            <div class="simon-pwa-popup-body">
                <div class="simon-pwa-popup-title">Install Aplikasi SIMON-PC</div>
                <div class="simon-pwa-popup-desc">Buka lebih cepat langsung dari layar utama perangkat Anda.</div>
                <div class="simon-pwa-popup-actions">
                    <button type="button" class="simon-pwa-btn-install" id="simonPwaInstallNow">Install</button>
                    <button type="button" class="simon-pwa-btn-dismiss" id="simonPwaDismiss">Nanti</button>
                </div>
            </div>
        `;

        document.body.appendChild(popupEl);

        popupEl.querySelector('#simonPwaInstallNow')?.addEventListener('click', function () {
            if (!deferredPrompt) {
                removePopup();
                return;
            }
            deferredPrompt.prompt();
            deferredPrompt.userChoice.finally(function () {
                deferredPrompt = null;
                removePopup();
            });
        });

        popupEl.querySelector('#simonPwaDismiss')?.addEventListener('click', function () {
            sessionStorage.setItem(DISMISS_KEY, '1');
            removePopup();
        });
    }

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredPrompt = event;
        showInstallPopup();
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        removePopup();
    });
})();
