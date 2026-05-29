<x-app-layout>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">

    <main class="dashboard-main">
        <div class="dashboard-header">
            <div>
                <h1 class="dashboard-header__title">Panel de control</h1>
                <p class="dashboard-header__subtitle">Resumen de actividad y rendimiento del simulador</p>
            </div>
            <div class="dashboard-actions">
                <button type="button"
                    id="btn-exportar-excel"
                    data-url="{{ route('gestion.dashboard.export.excel') }}"
                    title="Exportar datos a Excel"
                    class="dashboard-btn dashboard-btn--excel">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Excel
                </button>
                <button type="button"
                    id="btn-exportar-pdf"
                    data-url="{{ route('gestion.dashboard.export.pdf') }}"
                    title="Exportar informe a PDF con gráficos"
                    class="dashboard-btn dashboard-btn--pdf">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                    PDF
                </button>
            </div>
        </div>

        <script type="application/json" id="dashboard-data">@json($dashboard_chart_data)</script>

        <div class="dashboard-kpis">
            <div class="dashboard-kpi">
                <span class="dashboard-kpi__label">Simulacros Hoy</span>
                <span class="dashboard-kpi__value dashboard-kpi__value--blue">{{ $total_simulacros_hoy }}</span>
            </div>
            <div class="dashboard-kpi">
                <span class="dashboard-kpi__label">Total Usuarios</span>
                <span class="dashboard-kpi__value dashboard-kpi__value--green">{{ $total_usuarios }}</span>
            </div>
            <div class="dashboard-kpi">
                <span class="dashboard-kpi__label">Simulacros Totales</span>
                <span class="dashboard-kpi__value dashboard-kpi__value--purple">{{ $total_simulacros }}</span>
            </div>
            <div class="dashboard-kpi">
                <span class="dashboard-kpi__label">Modos</span>
                <span class="dashboard-kpi__value dashboard-kpi__value--orange">{{ $total_modos }}</span>
            </div>
            <div class="dashboard-kpi">
                <span class="dashboard-kpi__label">Manuales PDF</span>
                <span class="dashboard-kpi__value dashboard-kpi__value--indigo">{{ $total_pdfs }}</span>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="dashboard-card dashboard-grid__wide">
                <h3 class="dashboard-card__title">
                    <span class="dashboard-card__dot dashboard-card__dot--blue"></span>
                    Top 10 Modos Más Realizados
                </h3>
                <div class="dashboard-chart">
                    <canvas id="graficoModos"></canvas>
                </div>
            </div>

            <div class="dashboard-card">
                <h3 class="dashboard-card__title">
                    <span class="dashboard-card__dot dashboard-card__dot--purple"></span>
                    Distribución por Tipo
                </h3>
                <div class="dashboard-chart">
                    <canvas id="graficoTipo"></canvas>
                </div>
            </div>

            <div class="dashboard-card dashboard-card--flex">
                <h3 class="dashboard-card__title">
                    <span class="dashboard-card__dot dashboard-card__dot--yellow"></span>
                    Ranking Top 5 Técnicos
                </h3>
                <div class="dashboard-ranking">
                    @foreach($top_tecnicos as $index => $tecnico)
                        <div class="dashboard-ranking__item">
                            <div class="dashboard-ranking__left">
                                <span class="dashboard-ranking__pos">#{{ $index + 1 }}</span>
                                <div>
                                    <span class="dashboard-ranking__name">{{ $tecnico->name }}</span>
                                    <span class="dashboard-ranking__count">{{ $tecnico->conversaciones_count }} simulacros</span>
                                </div>
                            </div>
                            <span class="dashboard-ranking__note {{ $tecnico->conversaciones_avg_nota >= 7 ? 'dashboard-ranking__note--ok' : 'dashboard-ranking__note--warn' }}">
                                {{ number_format($tecnico->conversaciones_avg_nota, 1) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="dashboard-card">
                <h3 class="dashboard-card__title">
                    <span class="dashboard-card__dot dashboard-card__dot--green"></span>
                    Distribución de Calificaciones
                </h3>
                <div class="dashboard-chart dashboard-chart--sm">
                    <canvas id="graficoDistribucion"></canvas>
                </div>
            </div>

            <div class="dashboard-card">
                <h3 class="dashboard-card__title">
                    <span class="dashboard-card__dot dashboard-card__dot--red"></span>
                    Evolución Global (Nota Media)
                </h3>
                <div class="dashboard-chart dashboard-chart--sm">
                    <canvas id="graficoEvolucion"></canvas>
                </div>
            </div>
        </div>
    </main>

    <footer class="dashboard-footer">
        <div class="dashboard-footer__inner">
            <a href="{{ route('gestion.ver_usuario_especifico') }}" title="Ver información específica de todos los usuarios" class="dashboard-footer__link dashboard-footer__link--users">
                <div class="dashboard-footer__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
                <span class="dashboard-footer__label">Usuarios</span>
            </a>

            <a href="{{ route('gestion.ver_simulacros') }}" title="Ver todos los simulacros realizados y su contenido" class="dashboard-footer__link dashboard-footer__link--sim">
                <div class="dashboard-footer__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </div>
                <span class="dashboard-footer__label">Simulacros</span>
            </a>

            <a href="#" title="Ver todas las asignaciones realizadas, por quién y para quién" class="dashboard-footer__link dashboard-footer__link--assign">
                <div class="dashboard-footer__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                    </svg>
                </div>
                <span class="dashboard-footer__label">Asignar</span>
            </a>

            <a href="{{ route('gestion.subirPDF') }}" title="Subir un PDF" class="dashboard-footer__link dashboard-footer__link--pdf">
                <div class="dashboard-footer__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                </div>
                <span class="dashboard-footer__label">PDFs</span>
            </a>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="{{ asset('js/dashboardData.js') }}"></script>
    <script src="{{ asset('js/dashboardGraficos.js') }}"></script>
    <script src="{{ asset('js/dashboardExport.js') }}"></script>
</x-app-layout>
