if ('serviceWorker' in navigator && window.isSecureContext) {
    navigator.serviceWorker.register('/sw.js').catch(error => console.warn('gTask offline fallback unavailable', error));
}

const installButton = document.querySelector('[data-install]');
if (installButton && !window.matchMedia('(display-mode: standalone)').matches) {
    let pending;
    window.addEventListener('beforeinstallprompt', event => {
        if (!window.matchMedia('(max-width: 767px)').matches) return;
        event.preventDefault();
        pending = event;
        installButton.hidden = false;
    });
    installButton.addEventListener('click', async () => {
        if (!pending) return;
        const prompt = pending;
        pending = null;
        installButton.hidden = true;
        await prompt.prompt();
    });
    window.addEventListener('appinstalled', () => {
        installButton.hidden = true;
        pending = null;
    });
}
