//Inicialización de DataTables para la vista de simulacros del técnico
document.addEventListener('DOMContentLoaded', function () {
    new DataTable('#simulacrosTable', {
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        },
        responsive: true,
        searching: false,
        serverSide: true,
        ajax: window.location.href,
        columns: [
            { data: 'simulacro', name: 'modo.nombre' },
            { data: 'dificultad', name: 'modo.dificultad' },
            { data: 'nota', name: 'nota' },
            { data: 'observacion', name: 'observacion' },
            { data: 'fecha', name: 'created_at' }
        ],
        initComplete: function (settings, json) {
            document.getElementById('simulacrosTable').classList.remove('opacity-0');
        }
    });
});
