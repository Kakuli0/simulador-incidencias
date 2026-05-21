//Inicialización de DataTables para la vista de gestión de simulacros
document.addEventListener('DOMContentLoaded', function () {
    new DataTable('#simulacrosTableGestion', {
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        },
        responsive: true,
        searching: true,
        initComplete: function (settings, json) {
            document.getElementById('simulacrosTableGestion').classList.remove('opacity-0');
        }
    });
});
