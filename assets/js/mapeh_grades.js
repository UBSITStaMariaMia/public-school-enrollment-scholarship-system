(() => {
    const components = [...document.querySelectorAll('[data-mapeh-component]')];
    for (const overall of document.querySelectorAll('[data-mapeh-overall]')) {
        const inputs = components.filter(input => input.dataset.mapehComponent === overall.dataset.mapehOverall);
        const saved = overall.textContent;
        const showOverall = () => {
            const grades = inputs.map(input => input.value === '' ? input.defaultValue : input.value);
            overall.textContent = grades.length === 2 && inputs.every(input => input.validity.valid) && grades.every(grade => grade !== '')
                ? Math.round((Number(grades[0]) + Number(grades[1])) / 2)
                : saved;
        };
        for (const input of inputs) input.addEventListener('input', showOverall);
    }
})();
