// Inicialización de DataTables para la vista de PDFs guardados

document.addEventListener('DOMContentLoaded', function () {
    const table = document.getElementById('tablaPDFs');
    if (!table) {
        return;
    }

    new DataTable('#tablaPDFs', {
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        },
        responsive: true,
        searching: true,
        ordering: true,
        columnDefs: [
            {
                searchable: false,
                orderable: false,
                targets: -1
            }
        ],
        initComplete: function () {
            table.classList.remove('opacity-0');
        }
    });
});
