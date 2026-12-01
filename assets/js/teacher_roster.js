(() => {
    const dialog = document.getElementById('teacher-roster-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    const frame = dialog.querySelector('iframe');
    const loading = dialog.querySelector('.teacher-roster-loading');
    const print = dialog.querySelector('[data-roster-print]');
    const zoomOut = dialog.querySelector('[data-roster-zoom-out]');
    const zoomIn = dialog.querySelector('[data-roster-zoom-in]');
    const zoomLevel = dialog.querySelector('output');
    let opener;
    let zoom = 100;
    let rosterDocument = null;

    function applyZoom() {
        zoomLevel.textContent = zoom + '%';
        zoomOut.disabled = !rosterDocument || zoom <= 80;
        zoomIn.disabled = !rosterDocument || zoom >= 140;
        rosterDocument?.documentElement.style.setProperty('--teacher-roster-zoom', zoom / 100);
    }

    document.querySelectorAll('[data-teacher-roster]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            opener = link;
            const url = new URL(link.href);
            url.searchParams.set('embedded', '1');

            rosterDocument = null;
            zoom = 100;
            applyZoom();
            print.disabled = true;
            frame.hidden = true;
            loading.hidden = false;
            frame.src = url.href;
            dialog.showModal();
        });
    });

    frame.addEventListener('load', () => {
        if (!dialog.open || frame.contentDocument?.URL === 'about:blank') return;
        const loadedDocument = frame.contentDocument;
        rosterDocument = loadedDocument?.body?.classList.contains('teacher-roster-document')
            ? loadedDocument
            : null;
        loadedDocument?.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') dialog.close();
        });
        loading.hidden = true;
        frame.hidden = false;
        print.disabled = !rosterDocument;
        applyZoom();
    });

    dialog.querySelector('[data-roster-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        frame.removeAttribute('src');
        rosterDocument = null;
        opener?.focus();
    });
    zoomOut.addEventListener('click', () => {
        zoom -= 10;
        applyZoom();
    });
    zoomIn.addEventListener('click', () => {
        zoom += 10;
        applyZoom();
    });
    print.addEventListener('click', () => {
        frame.contentWindow.focus();
        frame.contentWindow.print();
    });
})();
