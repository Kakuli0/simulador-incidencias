document.addEventListener('DOMContentLoaded', function () {
    //Grafico 1: Barras (simulacros) + Línea (nota media) con doble eje Y
    const ctxModos = document.getElementById('graficoModos').getContext('2d');
    new Chart(ctxModos, {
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
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Simulacros' }
                },
                y1: {
                    position: 'right',
                    beginAtZero: true,
                    max: 10,
                    title: { display: true, text: 'Nota (0-10)' },
                    grid: { display: false }
                }
            },
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });

    //Grafico 2: Tarta – Voz vs Texto
    const ctxTipo = document.getElementById('graficoTipo').getContext('2d');
    new Chart(ctxTipo, {
        type: 'pie',
        data: {
            labels: ['Voz', 'Texto'],
            datasets: [{
                data: [
                    window.datosDashboard.tipo.voz,
                    window.datosDashboard.tipo.texto
                ],
                backgroundColor: ['#6366F1', '#F59E0B'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
});