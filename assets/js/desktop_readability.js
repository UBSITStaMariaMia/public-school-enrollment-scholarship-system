(() => {
    if (window.top !== window || !CSS.supports('zoom', '1')) return;

    const desktopViewport = window.matchMedia('(any-pointer: fine)');
    const minimumPortalZoom = 0.67;
    const maximumPortalZoom = 1.25;

    function updateReadableScale() {
        const root = document.documentElement;
        const windowWidth = window.outerWidth;
        const viewportWidth = window.innerWidth;

        // Use the desktop window and layout viewport when the browser exposes their sizes.
        // Adjust the portal's scale while leaving the browser controls available.
        const estimatedZoom = windowWidth / viewportWidth;
        const limitedZoom = Math.max(minimumPortalZoom, Math.min(maximumPortalZoom, estimatedZoom));
        const canAdjust = desktopViewport.matches && windowWidth >= 1050 && viewportWidth > 0;
        const isCompensated = canAdjust && limitedZoom !== estimatedZoom;
        const exceedsMax = canAdjust && estimatedZoom > maximumPortalZoom;

        const modeChanged = root.hasAttribute('data-portal-zoom-ceiling') !== exceedsMax;
        root.toggleAttribute('data-portal-zoom-ceiling', exceedsMax);
        root.toggleAttribute('data-portal-zoom-compensated', isCompensated);
        if (isCompensated) {
            root.style.setProperty('--portal-readable-scale', String(limitedZoom / estimatedZoom));
        } else {
            root.style.removeProperty('--portal-readable-scale');
        }
        if (modeChanged) {
            document.dispatchEvent(new Event('portal:zoom-mode-changed'));
        }
    }

    window.addEventListener('resize', updateReadableScale);
    window.addEventListener('pageshow', updateReadableScale);
    if (desktopViewport.addEventListener) {
        desktopViewport.addEventListener('change', updateReadableScale);
    } else {
        desktopViewport.addListener(updateReadableScale);
    }
    updateReadableScale();
})();
