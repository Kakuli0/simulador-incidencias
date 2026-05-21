//Inicialización de DataTables para la vista de simulacros del técnico
document.addEventListener('DOMContentLoaded', function () {
    new DataTable('#simulacrosTable', {
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        },
        responsive: true,
        searching: false,
        initComplete: function (settings, json) {
            document.getElementById('simulacrosTable').classList.remove('opacity-0');
        }
    });
});
