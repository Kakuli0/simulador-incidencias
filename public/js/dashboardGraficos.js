document.addEventListener('DOMContentLoaded', function () {
    // 1. Grafico: Top 10 Modos (Barras + Línea)
    const ctxModos = document.getElementById('graficoModos');
    if (ctxModos) {
        new Chart(ctxModos.getContext('2d'), {
            type: 'bar',
            data: {
                labels: window.datosDashboard.labels,
                datasets: [
                    {
                        label: 'Simulacros realizados',
                        data: window.datosDashboard.totales,
                        backgroundColor: '#93C5FD',
                        order: 1
                    },
                    {
                        label: 'Nota media',
                        type: 'line',
                        data: window.datosDashboard.notas,
                        borderColor: '#22C55E',
                        backgroundColor: 'transparent',
                        pointBackgroundColor: '#22C55E',
                        yAxisID: 'y1',
                        order: 0
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, title: { display: true, text: 'Simulacros' } },
                    y1: { position: 'right', beginAtZero: true, max: 10, title: { display: true, text: 'Nota' }, grid: { display: false } }
                },
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }

    // 2. Grafico: Voz vs Texto (Tarta)
    const ctxTipo = document.getElementById('graficoTipo');
    if (ctxTipo) {
        new Chart(ctxTipo.getContext('2d'), {
            type: 'pie',
            data: {
                labels: ['Voz', 'Texto'],
                datasets: [{
                    data: [window.datosDashboard.tipo.voz, window.datosDashboard.tipo.texto],
                    backgroundColor: ['#6366F1', '#F59E0B'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }

    // 4. Grafico: Distribucion de Calificaciones (Histograma / Barras)
    const ctxDist = document.getElementById('graficoDistribucion');
    if (ctxDist) {
        new Chart(ctxDist.getContext('2d'), {
            type: 'bar',
            data: {
                labels: window.datosDashboard.distribucion.labels,
                datasets: [{
                    label: 'Cantidad de Técnicos',
                    data: window.datosDashboard.distribucion.data,
                    backgroundColor: ['#EF4444', '#FBBF24', '#3B82F6', '#10B981'],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
    }

    // 6. Grafico: Evolucion Global (Línea)
    const ctxEvol = document.getElementById('graficoEvolucion');
    if (ctxEvol) {
        new Chart(ctxEvol.getContext('2d'), {
            type: 'line',
            data: {
                labels: window.datosDashboard.evolucion.labels,
                datasets: [{
                    label: 'Nota Media Global',
                    data: window.datosDashboard.evolucion.data,
                    borderColor: '#EC4899',
                    backgroundColor: 'rgba(236, 72, 153, 0.1)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointBackgroundColor: '#EC4899'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, max: 10, ticks: { stepSize: 2 } }
                },
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
});