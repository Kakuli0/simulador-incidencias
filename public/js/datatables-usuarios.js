//Inicialización de DataTables para la vista de gestión de simulacros
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.querySelector('#tablaUsuariosFilter');
    const roleSelect = document.querySelector('#tablaUsuariosRolFilter');

    const table = new DataTable('#tablaUsuarios', {
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        },
        responsive: true,
        processing: true,
        ordering: false,
        searching: false,
        serverSide: true,
        ajax: {
            url: window.location.href,
            type: 'GET',
            dataType: 'json',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            data: function (d) {
                d.filter = searchInput ? searchInput.value.trim() : '';
                d.rol = roleSelect ? roleSelect.value : '';
                return d;
            }
        },
        columns: [
            { data: 'name', name: 'name' },
            { data: 'email', name: 'email' },
            { data: 'rol', name: 'rol' },
            { data: 'acciones', name: 'acciones', orderable: false, searchable: false }
        ],
        initComplete: function () {
            document.getElementById('tablaUsuarios').classList.remove('opacity-0');
        }
    });

    let searchTimer;
    const clearButton = document.querySelector('#tablaUsuariosClearFilters');

    function reloadTable() {
        table.ajax.reload();
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(reloadTable, 250);
        });
    }

    if (roleSelect) {
        roleSelect.addEventListener('change', function () {
            reloadTable();
        });
    }

    if (clearButton) {
        clearButton.addEventListener('click', function () {
            if (searchInput) searchInput.value = '';
            if (roleSelect) roleSelect.value = '';
            reloadTable();
        });
    }
});
