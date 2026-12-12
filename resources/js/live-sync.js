function isEditingInside(container) {
    const active = document.activeElement;
    if (!active || !container.contains(active)) {
        return false;
    }

    return active.matches('input, textarea, select');
}

function initLiveContainers() {
    const containers = document.querySelectorAll('[data-live-url]');
    if (containers.length === 0) {
        return;
    }

    containers.forEach((container) => {
        const url = container.getAttribute('data-live-url');
        if (!url) {
            return;
        }

        const intervalMs = Math.max(2000, parseInt(container.getAttribute('data-live-interval') || '4000', 10));
        let inFlight = false;

        const sync = async () => {
            if (document.hidden || inFlight || isEditingInside(container)) {
                return;
            }

            inFlight = true;
            try {
                const digest = container.getAttribute('data-live-digest') || '';
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-ROS-Digest': digest,
                    },
                    credentials: 'same-origin',
                });

                if (res.status === 204 || !res.ok) {
                    return;
                }

                // Re-check focus before replacing DOM so typing that began mid-fetch is preserved.
                if (isEditingInside(container)) {
                    return;
                }

                const nextDigest = res.headers.get('X-ROS-Digest');
                const html = await res.text();
                container.innerHTML = html;
                if (nextDigest !== null) {
                    container.setAttribute('data-live-digest', nextDigest);
                }
            } catch {
                // Ignore transient network errors and retry on the next tick.
            } finally {
                inFlight = false;
            }
        };

        setInterval(sync, intervalMs);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                sync();
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', initLiveContainers);
