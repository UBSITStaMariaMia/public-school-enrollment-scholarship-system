(() => {
    const date = document.querySelector('[data-default-device-date]');
    if (date) {
        const now = new Date();
        const localDate = [now.getFullYear(), String(now.getMonth() + 1).padStart(2, '0'),
            String(now.getDate()).padStart(2, '0')].join('-');

        if (localDate !== date.value && localDate >= date.min && localDate <= date.max) {
            const url = new URL(window.location.href);
            url.searchParams.set('date', localDate);
            window.location.replace(url);
            return;
        }
    }

    const progress = document.querySelector('[data-attendance-progress]');
    if (progress && progress.closest('form')) {
        const form = progress.closest('form');
        form.addEventListener('change', () => {
            const marked = form.querySelectorAll('.attendance-status-options input:checked').length;
            progress.textContent = `${marked} of ${progress.dataset.rosterSize} marked`;
        });
    }

    const clock = document.querySelector('[data-attendance-device-clock]');
    if (!clock) return;
    const timeFormat = new Intl.DateTimeFormat(undefined, { hour: 'numeric', minute: '2-digit' });
    const showTime = () => {
        clock.textContent = 'Device time · ' + timeFormat.format(new Date());
    };
    showTime();
    clock.hidden = false;
    window.setInterval(showTime, 1000);
})();
