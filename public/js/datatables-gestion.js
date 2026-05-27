//Inicialización de DataTables para la vista de gestión de simulacros
document.addEventListener('DOMContentLoaded', function () {
    new DataTable('#simulacrosTableGestion', {
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        },
        responsive: true,
        searching: true,
        serverSide: true,
        ajax: window.location.href, //Mantiene los parámetros GET en caso de que existan
        columns: [
            { data: 'tecnico', name: 'user.name' },
            { data: 'simulacro', name: 'modo.nombre' },
            { data: 'dificultad', name: 'modo.dificultad' },
            { data: 'nota', name: 'nota' },
            { data: 'observacion', name: 'observacion' },
            { data: 'fecha', name: 'created_at' }
        ],
        initComplete: function (settings, json) {
            document.getElementById('simulacrosTableGestion').classList.remove('opacity-0');
        }
    });
});
