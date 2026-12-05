(() => {
    const endpoint = document.currentScript.dataset.suggestionUrl;
    const inputs = '[data-search-suggestions]';
    const initialized = new WeakSet();
    const filterNames = [
        'search_by', 'grade', 'section', 'status', 'year', 'school_year',
        'program', 'role', 'teacher_subject', 'document_status', 'claiming_status',
        'participation', 'renewal'
    ];
    let nextId = 0;

    function initialize(input) {
        if (!input.form || initialized.has(input)) return;
        initialized.add(input);
        const form = input.form;
        const wrapper = document.createElement('span');
        wrapper.className = 'portal-search-autocomplete';
        input.before(wrapper);
        wrapper.append(input);

        const list = document.createElement('span');
        list.id = 'portal-search-suggestions-' + ++nextId;
        list.className = 'portal-search-suggestions';
        list.setAttribute('role', 'listbox');
        list.setAttribute('aria-label', 'Search suggestions');
        list.hidden = true;
        wrapper.append(list);

        const status = document.createElement('span');
        status.className = 'portal-visually-hidden';
        status.setAttribute('role', 'status');
        wrapper.append(status);

        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-controls', list.id);
        input.setAttribute('aria-expanded', 'false');
        input.autocomplete = 'off';

        let rows = [];
        let active = -1;
        let timer;
        let request;
        let composing = false;

        function close() {
            clearTimeout(timer);
            request?.abort();
            request = undefined;
            rows = [];
            active = -1;
            list.replaceChildren();
            list.hidden = true;
            status.textContent = '';
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
        }

        function highlight(index) {
            if (active >= 0) list.children[active].setAttribute('aria-selected', 'false');
            active = index;
            const option = list.children[active];
            option.setAttribute('aria-selected', 'true');
            input.setAttribute('aria-activedescendant', option.id);
            option.scrollIntoView({ block: 'nearest' });
        }

        function choose(index) {
            input.value = rows[index].value;
            close();
            const button = form.querySelector('.portal-search-button');
            if (button) button.click();
        }

        function schedule(direction = 0) {
            close();
            const query = input.value.trim();
            if (input.disabled || composing || query.length < 2) return;
            timer = setTimeout(async () => {
                const controller = new AbortController();
                request = controller;
                const url = new URL(endpoint, location.href);
                url.searchParams.set('q', query);
                url.searchParams.set('scope', input.dataset.searchSuggestions);
                const filters = new FormData(form);
                filterNames.forEach((name) => {
                    const value = filters.get(name);
                    if (typeof value === 'string' && value !== '') url.searchParams.set(name, value);
                });
                try {
                    const response = await fetch(url, { signal: controller.signal, cache: 'no-store' });
                    if (!response.ok) return;
                    const suggestions = await response.json();
                    if (request !== controller || document.activeElement !== input || input.value.trim() !== query) return;
                    rows = suggestions.filter((row) => typeof row.value === 'string' && typeof row.label === 'string');
                    if (!rows.length) {
                        status.textContent = 'No suggestions';
                        return;
                    }
                    list.replaceChildren(...rows.map(({ label }, index) => {
                        const option = document.createElement('span');
                        option.id = list.id + '-option-' + index;
                        option.dataset.index = index;
                        option.setAttribute('role', 'option');
                        option.setAttribute('aria-selected', 'false');
                        option.textContent = label;
                        return option;
                    }));
                    list.hidden = false;
                    input.setAttribute('aria-expanded', 'true');
                    status.textContent = rows.length === 1 ? '1 suggestion available' : rows.length + ' suggestions available';
                    if (direction) highlight(direction > 0 ? 0 : rows.length - 1);
                } catch {
                    // The regular search form remains available if suggestions fail to load.
                }
            }, direction ? 0 : 180);
        }

        input.addEventListener('input', () => schedule());
        input.addEventListener('compositionstart', () => { composing = true; close(); });
        input.addEventListener('compositionend', () => { composing = false; schedule(); });
        input.addEventListener('blur', close);
        form.addEventListener('submit', close);
        form.addEventListener('change', (event) => {
            if (event.target !== input) close();
        });

        input.addEventListener('keydown', (event) => {
            if (event.isComposing || composing) return;
            if (event.key === 'Escape' && (!list.hidden || request)) {
                event.preventDefault();
                close();
                return;
            }
            if (event.key === 'Enter' && active >= 0) {
                event.preventDefault();
                choose(active);
                return;
            }
            if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
            if (input.value.trim().length < 2) return;
            event.preventDefault();
            const direction = event.key === 'ArrowDown' ? 1 : -1;
            if (list.hidden) {
                schedule(direction);
                return;
            }
            const index = active < 0 && direction < 0 ? rows.length - 1 : active + direction;
            highlight(Math.max(0, Math.min(index, rows.length - 1)));
        });

        list.addEventListener('mousedown', (event) => {
            if (event.target.closest('[role="option"]')) event.preventDefault();
        });
        list.addEventListener('click', (event) => {
            const option = event.target.closest('[role="option"]');
            if (option) {
                event.preventDefault();
                choose(Number(option.dataset.index));
            }
        });
    }

    function initializeSearchFields() {
        document.querySelectorAll(inputs).forEach(initialize);
    }

    initializeSearchFields();
    document.addEventListener('portal:live-region-updated', initializeSearchFields);
})();
