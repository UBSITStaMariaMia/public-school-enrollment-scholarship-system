(() => {
    function updateSchedule(form) {
        const mode = form.elements.publication_mode;
        const fields = form.querySelector('#announcementScheduleFields');
        if (!mode || !fields) return;
        const scheduled = mode.value === 'schedule';
        fields.hidden = !scheduled;
        fields.querySelectorAll('input').forEach((input) => {
            input.disabled = !scheduled;
            input.required = scheduled;
        });
    }

    document.querySelectorAll('.announcement-form').forEach(updateSchedule);
    document.addEventListener('portal:dialog-loaded', (event) => {
        const form = event.target.querySelector('.announcement-form');
        if (form) updateSchedule(form);
    });
    document.addEventListener('change', (event) => {
        if (event.target.matches('.announcement-form [name="publication_mode"]')) {
            updateSchedule(event.target.form);
        }
    });
})();
