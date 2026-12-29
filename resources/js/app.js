import './bootstrap';

import Alpine from 'alpinejs';
import * as bootstrap from 'bootstrap';

window.Alpine = Alpine;
window.bootstrap = bootstrap;

Alpine.start();

const initializePwa = () => {
    const installDetails = [...document.querySelectorAll('[data-pwa-install]')];
    const isStandalone =
        window.matchMedia('(display-mode: standalone)').matches ||
        window.navigator.standalone === true;
    const isIos =
        /iphone|ipad|ipod/i.test(window.navigator.userAgent) ||
        (window.navigator.platform === 'MacIntel' &&
            window.navigator.maxTouchPoints > 1);
    const isMobileLayout = window.matchMedia('(max-width: 991.98px)').matches;
    let deferredInstallPrompt = null;
    let mobileCardExpired = false;

    if (installDetails.length > 0 && !isStandalone) {
        const mobileCard = installDetails.find(
            (details) => details.dataset.pwaPlacement === 'mobile',
        );
        let mobileCardDelay = 30000;

        if (mobileCard && isMobileLayout) {
            const mobileCardShownAtKey = 'careerpilot-pwa-install-card-shown-at';

            try {
                const savedShownAt = Number(
                    window.sessionStorage.getItem(mobileCardShownAtKey),
                );

                if (Number.isFinite(savedShownAt) && savedShownAt > 0) {
                    mobileCardDelay = Math.max(
                        0,
                        Math.min(
                            30000,
                            30000 - (Date.now() - savedShownAt),
                        ),
                    );
                } else {
                    window.sessionStorage.setItem(
                        mobileCardShownAtKey,
                        String(Date.now()),
                    );
                }
            } catch (error) {
                console.warn(
                    'CareerPilot could not persist the mobile install card timer.',
                    error,
                );
            }
        }

        mobileCardExpired = Boolean(
            mobileCard && isMobileLayout && mobileCardDelay === 0,
        );

        installDetails.forEach((details) => {
            const placement = details.dataset.pwaPlacement ?? 'floating';
            const shouldHide =
                (placement === 'sidebar' && isMobileLayout) ||
                (placement === 'mobile' &&
                    (!isMobileLayout || mobileCardExpired));
            const message = details.querySelector(
                '[data-pwa-install-message]',
            );
            const installButton = details.querySelector(
                '[data-pwa-install-button]',
            );

            details.hidden = shouldHide;
            if (!shouldHide && placement !== 'floating') {
                details.open = true;
            }
            if (message) {
                message.textContent = isIos
                    ? 'In Safari, tap Share, then choose Add to Home Screen.'
                    : 'Use your browser menu to install CareerPilot. If an install prompt is available, you can open it here.';
            }

            installButton?.addEventListener('click', async () => {
                if (!deferredInstallPrompt) {
                    return;
                }

                try {
                    await deferredInstallPrompt.prompt();
                    await deferredInstallPrompt.userChoice;
                    deferredInstallPrompt = null;
                    installDetails.forEach((card) => {
                        const button = card.querySelector(
                            '[data-pwa-install-button]',
                        );
                        if (button) {
                            button.hidden = true;
                        }
                    });
                } catch (error) {
                    console.error(
                        'CareerPilot installation prompt failed.',
                        error,
                    );
                }
            });
        });

        if (mobileCard && isMobileLayout && !mobileCardExpired) {
            window.setTimeout(() => {
                mobileCardExpired = true;
                mobileCard.hidden = true;
                mobileCard.open = false;
            }, mobileCardDelay);
        }

        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            deferredInstallPrompt = event;

            installDetails.forEach((details) => {
                const placement = details.dataset.pwaPlacement ?? 'floating';
                if (
                    (placement === 'sidebar' && isMobileLayout) ||
                    (placement === 'mobile' &&
                        (!isMobileLayout || mobileCardExpired))
                ) {
                    return;
                }

                const message = details.querySelector(
                    '[data-pwa-install-message]',
                );
                const installButton = details.querySelector(
                    '[data-pwa-install-button]',
                );
                details.hidden = false;
                details.open = true;
                if (message) {
                    message.textContent =
                        'Install CareerPilot to launch it from your home screen or app list.';
                }
                if (installButton) {
                    installButton.hidden = false;
                }
            });
        });

        window.addEventListener('appinstalled', () => {
            deferredInstallPrompt = null;
            installDetails.forEach((details) => {
                details.hidden = true;
            });
        });
    }

    if (
        'serviceWorker' in navigator &&
        window.isSecureContext
    ) {
        navigator.serviceWorker.register('/sw.js').catch((error) => {
            console.error('CareerPilot service worker registration failed.', error);
        });
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializePwa, { once: true });
} else {
    initializePwa();
}
