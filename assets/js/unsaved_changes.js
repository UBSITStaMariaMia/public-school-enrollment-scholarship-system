document.querySelectorAll('[data-warn-unsaved]').forEach((form) => {
    const currentValues = () => new URLSearchParams(new FormData(form)).toString();
    const originalValues = currentValues();

    function warn(event) {
        if (currentValues() !== originalValues) {
            event.preventDefault();
            event.returnValue = '';
        }
    }

    function track() {
        window.removeEventListener('beforeunload', warn);
        if (currentValues() !== originalValues) {
            window.addEventListener('beforeunload', warn);
        }
    }

    form.addEventListener('input', track);
    form.addEventListener('change', track);
    form.addEventListener('submit', () => window.removeEventListener('beforeunload', warn));
    window.addEventListener('pageshow', track);
});
