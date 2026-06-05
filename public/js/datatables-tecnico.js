//Inicialización de DataTables para la vista de simulacros del técnico
let table;
document.addEventListener('DOMContentLoaded', function () {
    const nombreSimulacroInput = document.getElementById('nombreSimulacro');
    const ordenarNotasSelect = document.getElementById('ordenarNotas');
    const clearFiltersButton = document.getElementById('tecnicoClearFilters');

    table = new DataTable('#simulacrosTable', {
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
                d.nombre_simulacro = nombreSimulacroInput ? nombreSimulacroInput.value.trim() : '';
                d.ordenar_notas = ordenarNotasSelect ? ordenarNotasSelect.value : '';
                return d;
            }
        },
        columns: [
            { data: 'simulacro', name: 'modo.nombre' },
            { data: 'dificultad', name: 'modo.dificultad' },
            { data: 'nota', name: 'nota' },
            { data: 'observacion', name: 'observacion' },
            { data: 'fecha', name: 'created_at' }
        ],
        createdRow: function (row, data, dataIndex) {
            row.classList.add('cursor-pointer', 'hover:bg-[#F8FAFC]', 'dark:hover:bg-gray-700', 'transition-colors', 'group');
            row.addEventListener('click', function () {
                var url = row.getAttribute('data-url');
                if (url) {
                    window.location.href = url;
                }
            });
        },
        initComplete: function (settings, json) {
            document.getElementById('simulacrosTable').classList.remove('opacity-0');
        }
    });

    const filterForm = document.querySelector('#tecnicoFilterForm');
    function updateUrl() {
        if (!filterForm) return;
        const formData = new FormData(filterForm);
        const params = new URLSearchParams(formData);
        window.history.pushState({}, '', window.location.pathname + '?' + params.toString());
    }

    function reloadTable() {
        updateUrl();
        table.ajax.reload();
    }

    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            reloadTable();
        });
    }

    let debounceTimer;
    function debounceReload() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(reloadTable, 250);
    }

    if (nombreSimulacroInput) {
        nombreSimulacroInput.addEventListener('input', debounceReload);
    }

    if (ordenarNotasSelect) {
        ordenarNotasSelect.addEventListener('change', reloadTable);
    }

    if (clearFiltersButton) {
        clearFiltersButton.addEventListener('click', function () {
            if (nombreSimulacroInput) nombreSimulacroInput.value = '';
            if (ordenarNotasSelect) ordenarNotasSelect.value = '';
            reloadTable();
        });
    }
});

