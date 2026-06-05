<x-app-layout>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">

    <main class="dashboard-main">
        {{-- Cabecera --}}
        <div class="dashboard-header">
            <div>
                <h1 class="dashboard-header__title">Panel de control</h1>
                <p class="dashboard-header__subtitle">Resumen de actividad y rendimiento del simulador — {{ \Carbon\Carbon::now()->translatedFormat('F Y') }}</p>
            </div>
            <div class="dashboard-actions">
                @if(auth()->user()->rol === 'admin')
                <a href="{{ route('gestion.objetivos') }}"
                   class="dashboard-btn dashboard-btn--goals"
                   title="Gestionar objetivos mensuales">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    Objetivos
                </a>
                @endif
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

        {{-- KPIs --}}
        <div class="dashboard-kpis">

            {{-- KPI 1: Simulacros Este Mes --}}
            @php $obj1 = $objetivos_mes->get('Simulacros Este Mes') @endphp
            <div class="dashboard-kpi">
                <div class="dashboard-kpi__icon dashboard-kpi__icon--blue">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </div>
                <span class="dashboard-kpi__label">Simulacros Este Mes</span>
                <span class="dashboard-kpi__value dashboard-kpi__value--blue">{{ $simulacros_este_mes }}</span>
                @if($obj1)
                <div class="dashboard-kpi__progress-wrap">
                    <div class="dashboard-kpi__progress-bar">
                        <div class="dashboard-kpi__progress-fill dashboard-kpi__progress-fill--blue"
                             style="width: {{ $obj1->porcentaje }}%"></div>
                    </div>
                    <span class="dashboard-kpi__progress-label">{{ $obj1->porcentaje }}% de {{ $obj1->objetivo }}</span>
                </div>
                @endif
            </div>

            {{-- KPI 2: Nota Media Global --}}
            @php $obj2 = $objetivos_mes->get('Nota Media Global') @endphp
            <div class="dashboard-kpi">
                <div class="dashboard-kpi__icon dashboard-kpi__icon--green">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                    </svg>
                </div>
                <span class="dashboard-kpi__label">Nota Media Global</span>
                <span class="dashboard-kpi__value dashboard-kpi__value--green">{{ $nota_media_global }}<small>/10</small></span>
                @if($obj2)
                <div class="dashboard-kpi__progress-wrap">
                    <div class="dashboard-kpi__progress-bar">
                        <div class="dashboard-kpi__progress-fill dashboard-kpi__progress-fill--green"
                             style="width: {{ $obj2->porcentaje }}%"></div>
                    </div>
                    <span class="dashboard-kpi__progress-label">{{ $obj2->porcentaje }}% de {{ $obj2->objetivo }}</span>
                </div>
                @endif
            </div>

            {{-- KPI 3: Tasa de Aprobados --}}
            @php $obj3 = $objetivos_mes->get('Tasa de Aprobados') @endphp
            <div class="dashboard-kpi">
                <div class="dashboard-kpi__icon dashboard-kpi__icon--purple">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                    </svg>
                </div>
                <span class="dashboard-kpi__label">Tasa de Aprobados</span>
                <span class="dashboard-kpi__value dashboard-kpi__value--purple">{{ $tasa_aprobados }}<small>%</small></span>
                @if($obj3)
                <div class="dashboard-kpi__progress-wrap">
                    <div class="dashboard-kpi__progress-bar">
                        <div class="dashboard-kpi__progress-fill dashboard-kpi__progress-fill--purple"
                             style="width: {{ $obj3->porcentaje }}%"></div>
                    </div>
                    <span class="dashboard-kpi__progress-label">{{ $obj3->porcentaje }}% de {{ $obj3->objetivo }}%</span>
                </div>
                @endif
            </div>

            {{-- KPI 4: Técnicos Activos Este Mes --}}
            @php $obj4 = $objetivos_mes->get('Técnicos Activos') @endphp
            <div class="dashboard-kpi">
                <div class="dashboard-kpi__icon dashboard-kpi__icon--orange">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <span class="dashboard-kpi__label">Técnicos Activos</span>
                <span class="dashboard-kpi__value dashboard-kpi__value--orange">{{ $tecnicos_activos }}</span>
                @if($obj4)
                <div class="dashboard-kpi__progress-wrap">
                    <div class="dashboard-kpi__progress-bar">
                        <div class="dashboard-kpi__progress-fill dashboard-kpi__progress-fill--orange"
                             style="width: {{ $obj4->porcentaje }}%"></div>
                    </div>
                    <span class="dashboard-kpi__progress-label">{{ $obj4->porcentaje }}% de {{ $obj4->objetivo }}</span>
                </div>
                @endif
            </div>

            {{-- KPI 5: Asignaciones Pendientes --}}
            @php $obj5 = $objetivos_mes->get('Asignaciones Pendientes') @endphp
            <div class="dashboard-kpi">
                <div class="dashboard-kpi__icon dashboard-kpi__icon--red">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span class="dashboard-kpi__label">Asignaciones Pendientes</span>
                <span class="dashboard-kpi__value dashboard-kpi__value--red">{{ $asignaciones_pendientes }}</span>
                @if($obj5)
                <div class="dashboard-kpi__progress-wrap">
                    <div class="dashboard-kpi__progress-bar">
                        <div class="dashboard-kpi__progress-fill dashboard-kpi__progress-fill--red"
                             style="width: {{ $obj5->porcentaje }}%"></div>
                    </div>
                    <span class="dashboard-kpi__progress-label">{{ $obj5->porcentaje }}% de {{ $obj5->objetivo }}</span>
                </div>
                @endif
            </div>

        </div>

        {{-- Gráficos --}}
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

            <div class="dashboard-card">
                <h3 class="dashboard-card__title">
                    <span class="dashboard-card__dot dashboard-card__dot--orange"></span>
                    Simulacros por Dificultad
                </h3>
                <div class="dashboard-chart dashboard-chart--sm">
                    <canvas id="graficoDificultad"></canvas>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="{{ asset('js/dashboardData.js') }}"></script>
    <script src="{{ asset('js/dashboardGraficos.js') }}"></script>
    <script src="{{ asset('js/dashboardExport.js') }}"></script>
</x-app-layout>
