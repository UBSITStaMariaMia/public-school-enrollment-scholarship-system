(() => {
    let pressedOpenTrigger;
    document.addEventListener('pointerdown', event => {
        const trigger = event.target.closest('.portal-row-trigger');
        const openPanel = trigger?.parentElement.querySelector('.portal-row-action-panel[popover]');
        // A pointer release can dismiss the native popover before the click reaches the summary.
        pressedOpenTrigger = openPanel?.matches(':popover-open') ? trigger : null;
    }, true);

    document.addEventListener('click', event => {
        const trigger = event.target.closest('.portal-row-trigger');
        const wasOpenOnPress = event.detail > 0 && trigger === pressedOpenTrigger;
        pressedOpenTrigger = null;
        if (!trigger) return;

        const menu = trigger.parentElement;
        const panel = menu.querySelector('.portal-row-action-panel');
        if (typeof panel.showPopover !== 'function') return;

        event.preventDefault();

        if (panel.matches(':popover-open') || wasOpenOnPress) {
            if (panel.matches(':popover-open')) panel.hidePopover();
            menu.open = false;
            return;
        }

        if (!panel.hasAttribute('popover')) {
            panel.setAttribute('popover', 'auto');
            panel.addEventListener('toggle', () => {
                if (!panel.matches(':popover-open')) menu.open = false;
            });
        }

        menu.open = true;
        const margin = 8;
        const viewportWidth = document.documentElement.clientWidth;
        const viewportHeight = document.documentElement.clientHeight;
        const scale = parseFloat(getComputedStyle(document.body).zoom) || 1;
        const anchor = trigger.getBoundingClientRect();
        const below = viewportHeight - anchor.bottom - margin * 2;
        const above = anchor.top - margin * 2;

        panel.style.maxWidth = Math.max(0, viewportWidth - margin * 2) / scale + 'px';
        panel.style.maxHeight = '';
        panel.showPopover();

        const openAbove = panel.getBoundingClientRect().height > below && above > below;
        panel.style.maxHeight = Math.max(44, openAbove ? above : below) / scale + 'px';
        const { width, height } = panel.getBoundingClientRect();
        const left = Math.max(margin, Math.min(anchor.right - width, viewportWidth - width - margin));
        const top = openAbove ? Math.max(margin, anchor.top - height - margin) : anchor.bottom + margin;
        panel.style.left = left / scale + 'px';
        panel.style.top = top / scale + 'px';
    });

    if (typeof HTMLElement.prototype.hidePopover === 'function') {
        const dismissMovedMenu = event => {
            const panel = document.querySelector('.portal-row-action-panel:popover-open');
            if (!panel || panel === event.target || (event.target instanceof Node && panel.contains(event.target))) return;

            const returnFocus = panel.contains(document.activeElement);
            panel.hidePopover();
            if (returnFocus) panel.parentElement.querySelector('.portal-row-trigger').focus({ preventScroll: true });
        };
        document.addEventListener('scroll', dismissMovedMenu, true);
        window.addEventListener('resize', dismissMovedMenu);
    }

    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || event.defaultPrevented || document.querySelector('dialog[open]')) return;
        const menu = event.target.closest('.portal-row-actions[open]');
        if (!menu) return;

        const panel = menu.querySelector('.portal-row-action-panel');
        if (typeof panel.hidePopover === 'function' && panel.matches(':popover-open')) panel.hidePopover();
        menu.open = false;
        menu.querySelector('.portal-row-trigger').focus();
        event.preventDefault();
    });
})();
