//Inicialización de DataTables para la vista de gestión de simulacros
document.addEventListener('DOMContentLoaded', function () {
    new DataTable('#tablaUsuarios', {
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        },
        responsive: true,
        searching: true,
        columnDefs: [
            {
                searchable: false,
                orderable: false,
                targets: -1
            }
        ],
        initComplete: function (settings, json) {
            document.getElementById('tablaUsuarios').classList.remove('opacity-0');
        }
    });
});
