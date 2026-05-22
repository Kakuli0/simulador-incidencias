document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('pdf-form');
    const formTitle = document.getElementById('form-title');
    const submitButton = document.getElementById('submit-button');
    const cancelButton = document.getElementById('cancel-button');
    const methodField = document.getElementById('method-field');
    const originalAction = form.action;
    const originalTitle = formTitle.innerText;
    const originalSubmitText = submitButton.innerText;

    cancelButton.addEventListener('click', function () {
        resetPdfForm();
    });

    window.editPdf = function (pdf) {
        formTitle.innerText = 'Editar PDF';
        submitButton.innerText = 'Actualizar PDF';
        cancelButton.classList.remove('hidden');
        methodField.innerHTML = '<input type="hidden" name="_method" value="PATCH">';
        form.action = '/gestion/subir-pdf/' + pdf.id;
        document.getElementById('nombrePDF').value = pdf.nombre;
    };

    function resetPdfForm() {
        formTitle.innerText = originalTitle;
        submitButton.innerText = originalSubmitText;
        cancelButton.classList.add('hidden');
        methodField.innerHTML = '';
        form.action = originalAction;
        form.reset();
    }
});