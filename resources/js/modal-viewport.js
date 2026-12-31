// Some mobile browsers pan the visual viewport instead of resizing the page.
const viewport = window.visualViewport;
const mobile = matchMedia('(max-width:767px), (pointer:coarse) and (max-width:1024px)');

if (viewport && document.querySelector('.task-modal, body.ads')) {
    const root = document.documentElement;
    let frame;
    let reveal = false;

    function update() {
        frame = null;
        if (!mobile.matches || viewport.scale !== 1) {
            root.style.removeProperty('--modal-height');
            root.style.removeProperty('--modal-top');
            return;
        }

        root.style.setProperty('--modal-height', viewport.height + 'px');
        root.style.setProperty('--modal-top', viewport.offsetTop + 'px');

        const field = document.activeElement;
        if (reveal && field?.matches('input, textarea, select, [contenteditable=true]') &&
            field.closest('.task-modal, dialog[open]')) {
            field.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'instant' });
        }
        reveal = false;
    }

    function schedule(event) {
        if (event.type !== 'scroll') reveal = true;
        frame ??= requestAnimationFrame(update);
    }

    viewport.addEventListener('resize', schedule);
    viewport.addEventListener('scroll', schedule);
    mobile.addEventListener('change', schedule);
    document.addEventListener('focusin', schedule);
    update();
}
