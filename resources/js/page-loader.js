const overlay = document.querySelector('[data-page-loader]');
if (overlay) {
    let pending = false, timer;
    const dismiss = overlay.querySelector('[data-loader-dismiss]');
    const reset = () => {
        pending = false;
        overlay.hidden = true;
        dismiss.hidden = true;
        document.documentElement.removeAttribute('aria-busy');
        clearTimeout(timer);
    };
    const show = () => {
        pending = true;
        overlay.hidden = false;
        document.documentElement.setAttribute('aria-busy', 'true');
        timer = setTimeout(() => { dismiss.hidden = false; }, 15000);
    };
    dismiss.addEventListener('click', reset);
    window.addEventListener('pageshow', reset);
    window.addEventListener('pagehide', reset);
    document.addEventListener('submit', event => {
        if (event.defaultPrevented || event.target.target === '_blank' || event.target.method === 'dialog') return;
        if (pending) { event.preventDefault(); return; }
        // Existing submit handlers may still cancel the action.
        queueMicrotask(() => { if (!event.defaultPrevented) show(); });
    });
    document.addEventListener('click', event => {
        const anchor = event.target.closest('a[href]');
        if (!anchor || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || anchor.hasAttribute('download') || (anchor.target && anchor.target !== '_self')) return;
        const url = new URL(anchor.href, location.href);
        if (url.origin !== location.origin || !['http:', 'https:'].includes(url.protocol) || (url.pathname === location.pathname && url.search === location.search && url.hash)) return;
        if (pending) { event.preventDefault(); return; }
        queueMicrotask(() => { if (!event.defaultPrevented) show(); });
    });
}
