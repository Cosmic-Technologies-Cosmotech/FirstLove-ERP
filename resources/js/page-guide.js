const guide = document.querySelector('[data-guide-dialog]');
const launcher = document.querySelector('[data-guide-open]');
if (guide && launcher && typeof guide.showModal === 'function') {
    let previousFocus;
    const close = () => guide.close();
    launcher.hidden = false;
    launcher.addEventListener('click', () => {
        previousFocus = document.activeElement;
        guide.showModal();
        document.documentElement.classList.add('fl-guide-is-open');
    });
    guide.querySelector('[data-guide-close]').addEventListener('click', close);
    guide.addEventListener('click', event => {
        const bounds = guide.getBoundingClientRect();
        if (event.target === guide && (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom)) close();
    });
    guide.addEventListener('close', () => {
        document.documentElement.classList.remove('fl-guide-is-open');
        if (previousFocus?.isConnected) previousFocus.focus();
    });
    window.addEventListener('pagehide', () => { if (guide.open) close(); });
}
