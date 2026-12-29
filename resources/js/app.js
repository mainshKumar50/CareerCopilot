import './bootstrap';

import Alpine from 'alpinejs';
import * as bootstrap from 'bootstrap';

window.Alpine = Alpine;
window.bootstrap = bootstrap;

Alpine.start();

const initializePwa = () => {
    const installDetails = document.querySelector('[data-pwa-install]');
    const installMessage = document.querySelector('[data-pwa-install-message]');
    const installButton = document.querySelector('[data-pwa-install-button]');
    const isStandalone =
        window.matchMedia('(display-mode: standalone)').matches ||
        window.navigator.standalone === true;
    const isIos =
        /iphone|ipad|ipod/i.test(window.navigator.userAgent) ||
        (window.navigator.platform === 'MacIntel' &&
            window.navigator.maxTouchPoints > 1);
    let deferredInstallPrompt = null;

    if (installDetails && !isStandalone) {
        installDetails.hidden = false;
        installMessage.textContent = isIos
            ? 'In Safari, tap Share, then choose Add to Home Screen.'
            : 'Use your browser menu to install CareerPilot. If an install prompt is available, you can open it here.';

        installButton.addEventListener('click', async () => {
            if (!deferredInstallPrompt) {
                return;
            }

            try {
                await deferredInstallPrompt.prompt();
                await deferredInstallPrompt.userChoice;
                deferredInstallPrompt = null;
                installButton.hidden = true;
            } catch (error) {
                console.error('CareerPilot installation prompt failed.', error);
            }
        });

        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            deferredInstallPrompt = event;
            installDetails.open = true;
            installMessage.textContent =
                'Install CareerPilot to launch it from your home screen or app list.';
            installButton.hidden = false;
        });

        window.addEventListener('appinstalled', () => {
            deferredInstallPrompt = null;
            installDetails.hidden = true;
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
