document.addEventListener('DOMContentLoaded', function () {
    const datos = window.datosDashboard || {};

    //Grafico: Top 10 Modos
    const ctxModos = document.getElementById('graficoModos');
    if (ctxModos && datos.labels) {
        new Chart(ctxModos.getContext('2d'), {
            type: 'bar',
            data: {
                labels: datos.labels,
                datasets: [
                    {
                        label: 'Simulacros realizados',
                        data: datos.totales,
                        backgroundColor: '#93C5FD',
                        order: 1
                    },
                    {
                        label: 'Nota media',
                        type: 'line',
                        data: datos.notas,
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

    //Grafico: Voz vs Texto (Doughnut más moderno que pie)
    const ctxTipo = document.getElementById('graficoTipo');
    if (ctxTipo && datos.tipo) {
        new Chart(ctxTipo.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Voz', 'Texto'],
                datasets: [{
                    data: [datos.tipo.voz, datos.tipo.texto],
                    backgroundColor: ['#6366F1', '#F59E0B'],
                    borderWidth: 2,
                    borderColor: '#fff',
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }

    //Grafico: Distribucion de Calificaciones
    const ctxDist = document.getElementById('graficoDistribucion');
    if (ctxDist && datos.distribucion) {
        new Chart(ctxDist.getContext('2d'), {
            type: 'bar',
            data: {
                labels: datos.distribucion.labels,
                datasets: [{
                    label: 'Cantidad',
                    data: datos.distribucion.data,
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

    //Grafico: Evolucion Global
    const ctxEvol = document.getElementById('graficoEvolucion');
    if (ctxEvol && datos.evolucion) {
        new Chart(ctxEvol.getContext('2d'), {
            type: 'line',
            data: {
                labels: datos.evolucion.labels,
                datasets: [{
                    label: 'Nota Media Global',
                    data: datos.evolucion.data,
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

    //Grafico: Simulacros por Dificultad (Polar Area)
    const ctxDif = document.getElementById('graficoDificultad');
    if (ctxDif && datos.dificultad) {
        new Chart(ctxDif.getContext('2d'), {
            type: 'polarArea',
            data: {
                labels: ['Fácil', 'Medio', 'Difícil'],
                datasets: [{
                    data: [datos.dificultad.facil, datos.dificultad.medio, datos.dificultad.dificil],
                    backgroundColor: [
                        'rgba(34, 197, 94, 0.7)',
                        'rgba(234, 179, 8, 0.7)',
                        'rgba(239, 68, 68, 0.7)'
                    ],
                    borderColor: ['#22C55E', '#EAB308', '#EF4444'],
                    borderWidth: 1.5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                },
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
});
