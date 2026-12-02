<script>
document.addEventListener('DOMContentLoaded', function () {
    const enrollmentType = document.querySelector('select[name="enrollment_type"]');
    const grade = document.querySelector('select[name="requested_grade_level_id"]');
    if (!enrollmentType || !grade) return;

    const gradeOptions = Array.from(grade.options);
    const gradeSeven = gradeOptions.find(function (option) { return option.dataset.gradeLevel === '7'; });
    const continuingGradeId = <?= (int) $continuingGradeId ?>;
    const continuingGrade = gradeOptions.find(option => option.value === String(continuingGradeId));
    const placeholder = gradeOptions.find(option => option.value === '');
    const hint = document.getElementById('enrollment-grade-hint');
    let manualGrade = grade.value;
    let wasAutomatic = ['Continuing Student', 'Incoming Grade 7'].includes(enrollmentType.value);

    function syncGradeOptions() {
        if (!wasAutomatic) manualGrade = grade.value;
        wasAutomatic = ['Continuing Student', 'Incoming Grade 7'].includes(enrollmentType.value);
        const continuing = enrollmentType.value === 'Continuing Student';

        if (continuing || (enrollmentType.value === 'Incoming Grade 7' && gradeSeven)) {
            const option = continuing ? continuingGrade : gradeSeven;
            grade.replaceChildren(option || placeholder);
            grade.value = option ? option.value : '';
        } else {
            grade.replaceChildren(...gradeOptions);
            grade.value = manualGrade;
        }

        if (hint) {
            hint.textContent = continuing
                ? (continuingGrade ? 'Selected from your recorded grade level.' : 'Your next grade could not be determined. Contact the registrar.')
                : '';
        }
    }

    enrollmentType.addEventListener('change', syncGradeOptions);
    syncGradeOptions();
});
</script>
