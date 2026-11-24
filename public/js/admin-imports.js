document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('import-history');

    if (!container) {
        return;
    }

    const statusUrl = container.dataset.statusUrl;
    let timer = null;

    async function refreshImports() {
        try {
            const response = await fetch(statusUrl, {
                headers: {
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            container.innerHTML = data.html;

            if (data.active) {
                scheduleRefresh();
            }
        } catch (error) {
            console.error('Import status refresh failed:', error);

            // Retry after a temporary connection failure.
            scheduleRefresh();
        }
    }

    function scheduleRefresh() {
        clearTimeout(timer);

        timer = setTimeout(refreshImports, 3000);
    }

    if (container.dataset.active === '1') {
        scheduleRefresh();
    }
});
