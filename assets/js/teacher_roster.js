(() => {
    const dialog = document.getElementById('teacher-roster-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    const frame = dialog.querySelector('iframe');
    const loading = dialog.querySelector('.teacher-roster-loading');
    const print = dialog.querySelector('[data-roster-print]');
    const savePdf = dialog.querySelector('[data-roster-save-pdf]');
    const pdfHint = dialog.querySelector('#print-pdf-hint');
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

    document.addEventListener('click', (event) => {
        const link = event.target.closest('[data-teacher-roster]');
        if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        opener = link;
        const url = new URL(link.href);
        url.searchParams.set('embedded', '1');

        rosterDocument = null;
        zoom = 100;
        applyZoom();
        print.disabled = true;
        if (savePdf) savePdf.disabled = true;
        if (pdfHint) pdfHint.hidden = !link.hasAttribute('data-pdf-preview');
        frame.hidden = true;
        loading.hidden = false;
        frame.src = url.href;
        dialog.showModal();
    });

    frame.addEventListener('load', () => {
        if (!dialog.open || frame.contentDocument?.URL === 'about:blank') return;
        const loadedDocument = frame.contentDocument;
        rosterDocument = loadedDocument?.body?.matches('.teacher-roster-document, .grade-card-document')
            ? loadedDocument
            : null;
        loadedDocument?.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') dialog.close();
        });
        loading.hidden = true;
        frame.hidden = false;
        print.disabled = !rosterDocument;
        if (savePdf) savePdf.disabled = !rosterDocument;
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
    function printDocument() {
        if (!rosterDocument) return;
        frame.contentWindow.focus();
        frame.contentWindow.print();
    }

    print.addEventListener('click', printDocument);
    savePdf?.addEventListener('click', () => {
        pdfHint.hidden = false;
        printDocument();
    });
})();
