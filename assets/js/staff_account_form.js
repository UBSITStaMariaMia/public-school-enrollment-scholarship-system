(() => {
    function syncSubject(scope) {
        scope.querySelectorAll('[data-teacher-subject-field]').forEach((field) => {
            const role = field.closest('form').elements.role_name;
            field.hidden = role.value !== 'Teacher';
            field.querySelector('select').disabled = field.hidden;
        });
    }

    syncSubject(document);
    document.addEventListener('portal:dialog-loaded', (event) => syncSubject(event.target));
    document.addEventListener('change', (event) => {
        if (event.target.matches('[name="role_name"]')) syncSubject(event.target.form);
    });
})();
