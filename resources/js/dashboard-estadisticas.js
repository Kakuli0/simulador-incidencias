/**
 * Dashboard de Estadísticas
 * Maneja la lógica de visualización de medias y gráficos en el inicio de gestión.
 */

window.initDashboardEstadisticas = function (config) {
    const ctx = document.getElementById('chartNotas').getContext('2d');
    let chart;
    const statsUrl = config.statsUrl;

    /**
     * Determina el color de la barra según la nota.
     * >= 8: Verde | >= 5: Ámbar | < 5: Rojo
     */
    function getBarColors(data) {
        return data.map(value => {
            if (value >= 8) return '#10b981';
            if (value >= 5) return '#F0E160';
            return '#ef4444';
        });
    }

    /**
     * Inicializa el gráfico de Chart.js por primera vez.
     */
    function initChart(labels, data) {
        chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Media de Notas',
                    data: data,
                    backgroundColor: getBarColors(data),
                    borderRadius: 0,
                    barThickness: 10,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1f2937',
                        titleFont: { size: 14 },
                        bodyFont: { size: 13 },
                        padding: 12,
                        cornerRadius: 8,
                        displayColors: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 10,
                        grid: { color: '#f3f4f6' },
                        ticks: { font: { weight: 'bold' } }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11 } }
                    }
                }
            }
        });
    }

    /**
     * Realiza una petición AJAX para obtener datos actualizados.
     * @param {string} tecnicoId - ID opcional del técnico para filtrar.
     */
    function updateData(tecnicoId = '') {
        const url = `${statsUrl}?tecnico_id=${tecnicoId}`;

        fetch(url)
            .then(response => {
                if (!response.ok) throw new Error('Error en la respuesta del servidor');
                return response.json();
            })
            .then(data => {
                // 1. Actualizar el valor de la Media Global
                const mediaGlobal = data.mediaGlobal !== null ? data.mediaGlobal : '0';
                document.getElementById('media_global_val').textContent = mediaGlobal;

                // 2. Actualizar o inicializar el gráfico de barras
                const labels = data.usuariosNotas.map(u => u.name);
                const values = data.usuariosNotas.map(u => u.media);

                if (!chart) {
                    initChart(labels, values);
                } else {
                    chart.data.labels = labels;
                    chart.data.datasets[0].data = values;
                    chart.data.datasets[0].backgroundColor = getBarColors(values);
                    chart.update();
                }

                // 3. Actualizar la tarjeta de comparación del técnico seleccionado
                const mediaTecnicoVal = document.getElementById('media_tecnico_val');
                const nombreTecnicoVal = document.getElementById('nombre_tecnico_val');
                const cardTecnico = document.getElementById('card_tecnico');

                if (data.mediaTecnico !== undefined && data.mediaTecnico !== null) {
                    mediaTecnicoVal.textContent = data.mediaTecnico;
                    nombreTecnicoVal.textContent = data.nombreTecnico;
                    cardTecnico.classList.remove('opacity-50');
                } else {
                    mediaTecnicoVal.textContent = '--';
                    nombreTecnicoVal.textContent = tecnicoId ? 'Sin datos para este técnico' : 'Seleccione un técnico para comparar';
                    cardTecnico.classList.add('opacity-50');
                }
            })
            .catch(error => {
                console.error('Error fetching statistics:', error);
            });
    }

    // Escuchar cambios en el selector de técnicos para actualizar los datos
    document.getElementById('filtro_tecnico').addEventListener('change', function (e) {
        updateData(e.target.value);
    });

    // Carga inicial de datos al abrir la página
    updateData();
};

