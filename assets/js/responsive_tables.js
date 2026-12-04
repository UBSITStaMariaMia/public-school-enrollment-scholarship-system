const tableScrollSelector = (
    '.page-container :is(.table-container, .table-responsive, .table-scroll, .records-table-wrapper, ' +
    '.staff-table-container, .announcement-table-wrapper, .masterlist-table-wrap, .renewal-table-wrap, .stipend-table-wrap)'
);

function updateTableScrollAccess(container) {
    const needsScroll = container.scrollWidth > container.clientWidth + 1;
    if (needsScroll) {
        container.tabIndex = 0;
        container.setAttribute('role', 'region');
        container.setAttribute('aria-label', 'Scrollable data table');
        container.setAttribute('data-scrollable-table', '');
    } else if (container.hasAttribute('data-scrollable-table')) {
        container.removeAttribute('tabindex');
        container.removeAttribute('role');
        container.removeAttribute('aria-label');
        container.removeAttribute('data-scrollable-table');
    }
}

function updateTables(root = document) {
    const containers = Array.from(root.querySelectorAll(tableScrollSelector));
    if (root.matches?.(tableScrollSelector)) containers.unshift(root);
    containers.forEach(function (container) {
        if (container.querySelector(':scope > table')) {
            updateTableScrollAccess(container);
        }
    });
}

updateTables();
window.addEventListener('resize', () => updateTables());
window.addEventListener('load', () => updateTables(), { once: true });
document.addEventListener('portal:live-region-updated', event => updateTables(event.target));
