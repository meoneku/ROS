const OVERLAY_ID = 'ros-page-skeleton-overlay';

function getOverlay() {
    return document.getElementById(OVERLAY_ID);
}

export function showSkeleton() {
    const overlay = getOverlay();
    if (!overlay) return;
    overlay.classList.remove('hidden');
    overlay.setAttribute('aria-hidden', 'false');
}

export function hideSkeleton() {
    const overlay = getOverlay();
    if (!overlay) return;
    overlay.classList.add('hidden');
    overlay.setAttribute('aria-hidden', 'true');
}

window.rosShowSkeleton = showSkeleton;
window.rosHideSkeleton = hideSkeleton;

document.addEventListener('DOMContentLoaded', () => {
    hideSkeleton();

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (event.button !== 0) return;

        const anchor = event.target.closest('a[href]');
        if (!anchor) return;
        if (anchor.hasAttribute('data-no-skeleton')) return;
        if (anchor.hasAttribute('download')) return;

        const target = anchor.getAttribute('target');
        if (target && target !== '_self') return;

        const href = anchor.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
            return;
        }

        try {
            const url = new URL(anchor.href, window.location.origin);
            if (url.origin !== window.location.origin) return;
            if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;
        } catch {
            return;
        }

        showSkeleton();
    });

    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.hasAttribute('data-no-skeleton')) return;
        if (form.getAttribute('target') === '_blank') return;

        showSkeleton();
    });
});

window.addEventListener('pageshow', () => {
    hideSkeleton();
});
