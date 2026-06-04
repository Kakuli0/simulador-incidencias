//Inicialización de DataTables para la vista de PDFs guardados

document.addEventListener('DOMContentLoaded', function () {
    const tableElement = document.getElementById('tablaPDFs');
    if (!tableElement) {
        return;
    }

    const searchInput = document.querySelector('#tablaPDFsFilter');

    const table = new DataTable('#tablaPDFs', {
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
                return d;
            }
        },
        columns: [
            { data: 'nombre', name: 'nombre' },
            { data: 'contenido', name: 'contenido' },
            { data: 'acciones', name: 'acciones', orderable: false, searchable: false }
        ],
        initComplete: function () {
            tableElement.classList.remove('opacity-0');
        }
    });

    let searchTimer;
    const clearButton = document.querySelector('#tablaPDFsClearFilters');

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                table.ajax.reload();
            }, 250);
        });
    }

    if (clearButton) {
        clearButton.addEventListener('click', function () {
            if (searchInput) {
                searchInput.value = '';
                table.ajax.reload();
            }
        });
    }
});
