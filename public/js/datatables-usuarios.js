//Inicialización de DataTables para la vista de gestión de simulacros
document.addEventListener('DOMContentLoaded', function () {
    new DataTable('#tablaUsuarios', {
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        },
        responsive: true,
        searching: true,
        serverSide: true,
        ajax: window.location.href,
        columns: [
            { data: 'name', name: 'name' },
            { data: 'email', name: 'email' },
            { data: 'rol', name: 'rol' },
            { data: 'acciones', name: 'acciones', orderable: false, searchable: false }
        ],
        initComplete: function (settings, json) {
            document.getElementById('tablaUsuarios').classList.remove('opacity-0');
        }
    });
});
