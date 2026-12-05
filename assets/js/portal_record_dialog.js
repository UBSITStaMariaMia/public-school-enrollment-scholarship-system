(() => {
    const dialog = document.getElementById('portal-record-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    const heading = dialog.querySelector('h2');
    const content = dialog.querySelector('[data-portal-dialog-content]');
    const close = dialog.querySelector('[data-portal-dialog-close]');
    let opener;
    let requestUrl;
    let loading;
    let saving = false;
    const savedRowKey = 'portal-dialog-saved-row';

    function rememberSavedRow(destination, rowId) {
        if (!rowId || destination.pathname !== location.pathname) return;
        try {
            sessionStorage.setItem(savedRowKey, JSON.stringify({
                page: destination.pathname + destination.search,
                rowId,
                left: window.scrollX,
                top: window.scrollY
            }));
        } catch {
            // The list still loads if browser storage is unavailable.
        }
    }

    function restoreSavedRow() {
        let saved;
        try {
            saved = JSON.parse(sessionStorage.getItem(savedRowKey));
            sessionStorage.removeItem(savedRowKey);
        } catch {
            return;
        }
        if (!saved || saved.page !== location.pathname + location.search) return;

        requestAnimationFrame(() => {
            window.scrollTo({ left: saved.left, top: saved.top, behavior: 'instant' });
            const row = document.getElementById(saved.rowId);
            if (!row) {
                const feedback = notice('Saved. This record is outside the current results.', 'status');
                feedback.classList.add('portal-saved-feedback');
                document.querySelector('main').append(feedback);
                setTimeout(() => feedback.remove(), 5000);
                return;
            }

            row.classList.add('portal-saved-row');
            const action = row.querySelector('.portal-row-trigger, [data-portal-dialog]');
            action?.focus({ preventScroll: true });
            const bounds = row.getBoundingClientRect();
            if (bounds.top < 0 || bounds.bottom > window.innerHeight) {
                row.scrollIntoView({ block: 'nearest', behavior: 'instant' });
            }
            setTimeout(() => row.classList.remove('portal-saved-row'), 3000);
        });
    }

    restoreSavedRow();

    function notice(message, role) {
        const paragraph = document.createElement('p');
        paragraph.textContent = message;
        paragraph.setAttribute('role', role);
        return paragraph;
    }

    async function showResponse(response, signal) {
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const fragment = requestUrl.hash
            ? page.getElementById(requestUrl.hash.slice(1))
            : page.querySelector('[data-portal-dialog-fragment]');
        if (fragment && !fragment.hasAttribute('data-portal-dialog-fragment')) {
            throw new Error('Requested view is unavailable');
        }
        if (!fragment) throw new Error('Dialog content is unavailable');
        if (!dialog.open || signal?.aborted) return;

        fragment.querySelectorAll('[data-portal-dialog-page-only]').forEach((item) => item.remove());
        content.replaceChildren(fragment);
        content.scrollTop = 0;
        const errors = fragment.querySelector('[data-portal-dialog-errors]');
        const firstField = fragment.querySelector('form :is(input:not([type="hidden"]), select, textarea):not([disabled])');
        (errors || firstField || heading).focus({ preventScroll: true });
        fragment.dispatchEvent(new Event('portal:dialog-loaded', { bubbles: true }));
    }

    document.addEventListener('click', async (event) => {
        const link = event.target.closest('a[data-portal-dialog]');
        if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || dialog.open) return;
        const originalUrl = new URL(link.href);
        if (originalUrl.origin !== location.origin) return;
        event.preventDefault();

        const menu = link.closest('.portal-row-actions');
        opener = menu?.querySelector('.portal-row-trigger') || link;
        const panel = link.closest('.portal-row-action-panel');
        if (typeof panel?.hidePopover === 'function' && panel.matches(':popover-open')) panel.hidePopover();
        if (menu) menu.open = false;

        requestUrl = new URL(originalUrl);
        for (const [key, value] of new URLSearchParams(link.dataset.portalDialogQuery)) {
            requestUrl.searchParams.set(key, value);
        }
        dialog.classList.toggle('portal-record-dialog-compact', link.hasAttribute('data-portal-dialog-compact'));
        heading.textContent = link.dataset.portalDialog;
        content.replaceChildren(notice('Loading…', 'status'));
        dialog.showModal();
        const request = new AbortController();
        loading = request;
        try {
            const response = await fetch(requestUrl, { signal: request.signal, cache: 'no-store' });
            if (!request.signal.aborted) await showResponse(response, request.signal);
        } catch {
            if (!request.signal.aborted && dialog.open) {
                const fallback = document.createElement('a');
                fallback.href = originalUrl.href;
                fallback.textContent = 'Open the full page';
                content.replaceChildren(notice('Could not load this view.', 'alert'), fallback);
            }
        }
    });

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!content.contains(form) || event.defaultPrevented) return;
        event.preventDefault();
        if (saving) return;

        const body = new FormData(form);
        saving = true;
        const submit = event.submitter;
        if (submit) submit.disabled = true;
        close.disabled = true;
        let navigating = false;
        try {
            const response = await fetch(requestUrl, {
                method: 'POST',
                body,
                headers: { 'X-Portal-Dialog': '1' }
            });
            if (response.ok && response.headers.get('Content-Type')?.includes('application/json')) {
                const result = await response.json();
                const destination = new URL(result.location, location.href);
                if (destination.origin !== location.origin) throw new Error('Unexpected save destination');
                rememberSavedRow(destination, result.rowId);
                navigating = true;
                location.assign(destination.href);
            } else {
                await showResponse(response);
            }
        } catch {
            content.querySelector('[data-portal-dialog-save-error]')?.remove();
            const message = notice('Could not confirm the save. Please try again.', 'alert');
            message.dataset.portalDialogSaveError = '';
            content.prepend(message);
        } finally {
            if (!navigating) {
                saving = false;
                if (submit) submit.disabled = false;
                close.disabled = false;
            }
        }
    });

    function dismiss() {
        if (saving) return;
        loading?.abort();
        dialog.close();
        content.replaceChildren();
        opener?.focus({ preventScroll: true });
    }

    close.addEventListener('click', dismiss);
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        dismiss();
    });
})();
