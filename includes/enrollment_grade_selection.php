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
    const documents = document.querySelector('[data-enrollment-documents]');
    const guidance = document.querySelector('[data-enrollment-document-guidance]');
    const identity = document.querySelector('[data-enrollment-identity]');
    const confirmation = document.querySelector('[data-enrollment-confirmation]');
    const instructions = {
        'Incoming Grade 7': 'Use your Grade 6 report card or another record accepted by the registrar. Show proof of identity if the school still needs it.',
        'Transferee': 'Use your signed report card or a letter from your former school certifying the last grade completed. Show proof of identity if the school still needs it.',
        'Returning': 'If you have been out of school for at least one year, bring your last report card to the registrar.'
    };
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

        if (documents) {
            documents.hidden = continuing || !enrollmentType.value;
            if (identity) identity.hidden = enrollmentType.value === 'Returning';
            documents.querySelectorAll('input').forEach(input => {
                input.disabled = documents.hidden || Boolean(input.closest('[hidden]'));
            });
        }
        if (guidance) {
            const instruction = instructions[enrollmentType.value];
            guidance.textContent = instruction ? instruction + ' Mark the documents you have.' : '';
        }
        if (confirmation) confirmation.hidden = !continuing;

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
