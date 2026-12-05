(() => {
    const button = document.querySelector('[data-mark-unrecorded]');
    if (!button) return;

    const groups = [...button.form.querySelectorAll('.attendance-status-options')];
    const unrecorded = () => groups.filter((group) => !group.querySelector('input:checked'));
    const updateButton = () => {
        button.disabled = unrecorded().length === 0;
    };

    button.hidden = false;
    button.addEventListener('click', () => {
        for (const group of unrecorded()) {
            group.querySelector('input[value="Present"]').checked = true;
        }
        updateButton();
    });
    button.form.addEventListener('change', updateButton);
    updateButton();
})();
