(() => {
    const regions = Array.from(document.querySelectorAll('[data-live-region]'));
    if (!regions.length) return;

    const interval = 15000;
    const snapshots = new Map(regions.map(region => [region, region.innerHTML]));
    let checking = false;

    const status = document.createElement('span');
    status.className = 'portal-live-update-status';
    status.setAttribute('role', 'status');
    document.querySelector('main').after(status);

    async function checkForUpdates() {
        if (document.hidden || checking || document.querySelector('dialog[open]')) return;
        checking = true;

        try {
            const response = await fetch(location.href, {
                cache: 'no-store',
                credentials: 'same-origin',
                redirect: 'error',
                headers: { 'X-Portal-Refresh': '1' },
                signal: AbortSignal.timeout(10000)
            });
            if (response.status === 401 && response.headers.get('X-Portal-Signed-Out') === '1') {
                location.reload();
                return;
            }
            if (!response.ok) return;

            const refreshedPage = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (document.hidden || document.querySelector('dialog[open]')) return;

            const refreshedRegions = new Map(
                Array.from(refreshedPage.querySelectorAll('[data-live-region]'), region => [region.dataset.liveRegion, region])
            );
            const updatedNames = [];
            const selection = document.getSelection();

            for (const region of regions) {
                if (region.contains(document.activeElement) ||
                    (selection && !selection.isCollapsed && selection.containsNode(region, true))) continue;

                const updated = refreshedRegions.get(region.dataset.liveRegion);
                if (!updated || snapshots.get(region) === updated.innerHTML) continue;

                snapshots.set(region, updated.innerHTML);
                const selects = region.matches('select') ? [region] : Array.from(region.querySelectorAll('select[name]'));
                const selectedValues = new Map(selects.map(select => [select.name, select.value]));
                const checkedChoices = Array.from(region.querySelectorAll('input:is([type="radio"], [type="checkbox"]):checked'));
                region.replaceChildren(...updated.childNodes);
                const updatedSelects = region.matches('select') ? [region] : region.querySelectorAll('select[name]');
                for (const select of updatedSelects) {
                    if (!selectedValues.has(select.name)) continue;

                    const previous = selectedValues.get(select.name);
                    if (Array.from(select.options).some(option => option.value === previous && !option.disabled)) {
                        select.value = previous;
                    }
                }
                if (checkedChoices.length) {
                    for (const choice of region.querySelectorAll('input:is([type="radio"], [type="checkbox"])')) {
                        choice.checked = checkedChoices.some(previous => previous.name === choice.name && previous.value === choice.value);
                    }
                }
                region.dispatchEvent(new Event('portal:live-region-updated', { bubbles: true }));
                updatedNames.push(region.dataset.liveRegion);
            }

            if (updatedNames.length) {
                status.replaceChildren(document.createTextNode(updatedNames.join(', ') + ' updated.'));
            }
        } catch {
            // Keep the current content during a network failure and retry at the next check.
        } finally {
            checking = false;
        }
    }

    window.setInterval(checkForUpdates, interval);
    document.addEventListener('visibilitychange', checkForUpdates);
})();
