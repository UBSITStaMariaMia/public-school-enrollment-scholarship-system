<script>
document.addEventListener('DOMContentLoaded', function () {
    const enrollmentType = document.querySelector('[name="enrollment_type"]');
    if (!enrollmentType) return;
    const documents = document.querySelector('[data-enrollment-documents]');
    const guidance = document.querySelector('[data-enrollment-document-guidance]');
    const identity = document.querySelector('[data-enrollment-identity]');
    const confirmation = document.querySelector('[data-enrollment-confirmation]');
    const instructions = {
        'Incoming Grade 7': 'Use your Grade 6 report card or another record accepted by the registrar. Show proof of identity if the school still needs it.',
        'Transferee': 'Use your signed report card or a letter from your former school certifying the last grade completed. Show proof of identity if the school still needs it.',
        'Returning': 'If you have been out of school for at least one year, bring your last report card to the registrar.'
    };
    function syncDocumentOptions() {
        const continuing = enrollmentType.value === 'Continuing Student';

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

    }

    enrollmentType.addEventListener('change', syncDocumentOptions);
    syncDocumentOptions();
});
</script>
