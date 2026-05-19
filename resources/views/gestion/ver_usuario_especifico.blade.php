<x-app-layout>
    <main class="py-8 px-6 space-y-6">

        <!-- Buscador -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <h1 class="text-2xl font-bold text-gray-800 uppercase tracking-widest">Buscar Usuario</h1>
            <form action="{{ route('gestion.ver_usuario_especifico') }}" method="GET"
                  class="flex items-center gap-2">
                <input
                    type="text"
                    name="nombre"
                    value="{{ $busqueda }}"
                    placeholder="Nombre del técnico..."
                    class="border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400 w-64"
                    autofocus
                >
                <button type="submit"
                        class="bg-blue-500 hover:bg-blue-600 text-white text-sm font-bold px-5 py-2 rounded-lg transition">
                    Buscar
                </button>
                @if($busqueda) <!-- Limpiar busqueda -->
                    <a href="{{ route('gestion.ver_usuario_especifico') }}"
                       class="text-sm text-gray-400 hover:text-red-500 font-bold px-2 transition">Limpiar</a>
                @endif
            </form>
        </div>

        @if($usuarios->isEmpty()) <!-- Si no se encuentra ningun usuario -->
            <div class="bg-white rounded-lg border border-gray-200 p-10 text-center text-gray-400 text-sm italic">
                No se encontraron usuarios.
            </div>

        @elseif($graficos) <!-- Si se encuentra un usuario -->
            @php $u = $usuarios->first(); @endphp

            <!-- Botón Volver -->
            <div class="mb-4">
                <a href="{{ route('gestion.ver_usuario_especifico') }}" class="inline-flex items-center gap-2 text-[11px] font-bold text-gray-400 hover:text-gray-800 transition-all uppercase tracking-widest group">
                    <div class="w-8 h-8 flex items-center justify-center rounded-lg bg-white border border-gray-200 shadow-sm group-hover:border-gray-300 group-hover:shadow-md transition-all">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </div>
                    Volver al buscador
                </a>
            </div>

            <script>
                window.datosUsuario = {
                    donut: {
                        aprobados: {{ $graficos['donut']['aprobados'] ?? 0 }},
                        suspensos: {{ $graficos['donut']['suspensos'] ?? 0 }}
                    },
                    diaria: {
                        labels: {!! json_encode($graficos['diaria']['labels'] ?? []) !!},
                        totales: {!! json_encode($graficos['diaria']['totales'] ?? []) !!},
                        notas: {!! json_encode($graficos['diaria']['notas'] ?? []) !!}
                    },
                    mensual: {
                        labels: {!! json_encode($graficos['mensual']['labels'] ?? []) !!},
                        totales: {!! json_encode($graficos['mensual']['totales'] ?? []) !!},
                        notas: {!! json_encode($graficos['mensual']['notas'] ?? []) !!}
                    }
                };
            </script>

            <!-- Donut + Tarjetas de perfil -->
            <div class="flex flex-wrap gap-4">

                <!-- Grafico 1: Aprobados y Suspensos -->
                <div class="flex-1 min-w-[280px] bg-white rounded-lg shadow-sm border border-gray-200 p-5 flex flex-col">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-gray-500 mb-4">Estadísticas Generales</p>
                    <div class="relative h-52 flex-1">
                        <canvas id="graficoDonut"></canvas>
                    </div>
                    <div class="h-1 bg-indigo-500 -mx-5 mt-4"></div>
                </div>

                <!-- Tarjetas de perfil del usuario -->
                <div class="flex-1 min-w-[280px] flex flex-wrap gap-4">

                    <!-- Nombre -->
                    <div class="flex-1 min-w-[130px] bg-white rounded-lg shadow-sm border border-gray-200 px-5 pt-4 flex flex-col overflow-hidden text-center">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-gray-500">Nombre</p>
                        <p class="text-xl font-bold text-gray-800 leading-tight mt-2">{{ $u->name }}</p>
                        <p class="text-[11px] text-gray-400 mt-1 mb-3">{{ $u->email }}</p>
                        <div class="h-1 bg-blue-500 -mx-5 mt-auto"></div>
                    </div>

                    <!-- Rol -->
                    <div class="flex-1 min-w-[130px] bg-white rounded-lg shadow-sm border border-gray-200 px-5 pt-4 flex flex-col overflow-hidden text-center">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-gray-500">Rol</p>
                        <p class="text-2xl font-bold mt-2
                            @if($u->rol === 'admin') text-purple-500
                            @elseif($u->rol === 'jefe_tecnico') text-blue-500
                            @else text-green-500 @endif">
                            {{ $u->rol === 'jefe_tecnico' ? 'Jefe' : ucfirst($u->rol) }}
                        </p>
                        <p class="text-[11px] text-gray-400 mt-1 mb-3">{{ str_replace('_', ' ', $u->rol) }}</p>
                        <div class="h-1 mt-auto -mx-5
                            @if($u->rol === 'admin') bg-purple-500
                            @elseif($u->rol === 'jefe_tecnico') bg-blue-500
                            @else bg-green-500 @endif">
                        </div>
                    </div>

                    <!-- Total Simulacros -->
                    <div class="flex-1 min-w-[130px] bg-white rounded-lg shadow-sm border border-gray-200 px-5 pt-4 flex flex-col overflow-hidden text-center">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-gray-500">Simulacros</p>
                        <p class="text-5xl font-bold text-green-500 leading-none mt-2">{{ $u->conversaciones_count }}</p>
                        <p class="text-[11px] text-gray-400 mt-1 mb-3">Realizados en total</p>
                        <div class="h-1 bg-green-500 -mx-5 mt-auto"></div>
                    </div>

                    <!-- Nota Media -->
                    <div class="flex-1 min-w-[130px] bg-white rounded-lg shadow-sm border border-gray-200 px-5 pt-4 flex flex-col overflow-hidden text-center">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-gray-500">Nota Media</p>
                        @php $nota = round($u->conversaciones_avg_nota, 1); @endphp
                        <p class="text-5xl font-bold leading-none mt-2
                            {{ $nota >= 7 ? 'text-green-500' : ($nota >= 5 ? 'text-yellow-500' : 'text-red-500') }}">
                            {{ $u->conversaciones_count > 0 ? $nota : '—' }}
                        </p>
                        <p class="text-[11px] text-gray-400 mt-1 mb-3">Sobre 10</p>
                        <div class="h-1 -mx-5 mt-auto
                            {{ $nota >= 7 ? 'bg-green-500' : ($nota >= 5 ? 'bg-yellow-500' : 'bg-red-500') }}">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Evolucion Diaria + Rendimiento Mensual -->
            <div class="flex flex-wrap gap-4">

                <!-- Grafico 2: Evolucion Diaria -->
                <div class="flex-1 min-w-[300px] bg-white rounded-lg shadow-sm border border-gray-200 p-5 flex flex-col">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-gray-500 mb-1">Evolucion Diaria</p>
                    <p class="text-[10px] text-gray-400 mb-4">Simulacros por día · últimos 30 días</p>
                    <div class="relative h-56 flex-1">
                        <canvas id="graficoDiario"></canvas>
                    </div>
                    <div class="h-1 bg-yellow-500 -mx-5 mt-4"></div>
                </div>

                <!-- Grafico 3: Rendimiento Mensual -->
                <div class="flex-1 min-w-[300px] bg-white rounded-lg shadow-sm border border-gray-200 p-5 flex flex-col">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-gray-500 mb-1">Rendimiento Mensual</p>
                    <p class="text-[10px] text-gray-400 mb-4">Simulacros por mes · últimos 12 meses</p>
                    <div class="relative h-56 flex-1">
                        <canvas id="graficoMensual"></canvas>
                    </div>
                    <div class="h-1 bg-orange-500 -mx-5 mt-4"></div>
                </div>
            </div>
        @else <!-- Mostrar Tabla de usuarios -->
            <p class="text-sm text-gray-500">
                {{ $usuarios->count() }} resultado(s) para <strong>"{{ $busqueda }}"</strong>. Afina la búsqueda para ver el perfil detallado.
            </p>
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-widest text-gray-400">Nombre</th>
                            <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-widest text-gray-400">Email</th>
                            <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-widest text-gray-400">Rol</th>
                            <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-widest text-gray-400 text-center">Simulacros</th>
                            <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-widest text-gray-400 text-center">Nota Media</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($usuarios as $usuario)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 font-semibold text-gray-800">{{ $usuario->name }}</td>
                                <td class="px-6 py-4 text-gray-500">{{ $usuario->email }}</td>
                                <td class="px-6 py-4">
                                    @if($usuario->rol === 'admin')
                                        <span class="bg-purple-100 text-purple-700 text-[10px] font-bold px-2 py-1 rounded-full uppercase">Admin</span>
                                    @elseif($usuario->rol === 'jefe_tecnico')
                                        <span class="bg-blue-100 text-blue-700 text-[10px] font-bold px-2 py-1 rounded-full uppercase">Jefe Técnico</span>
                                    @else
                                        <span class="bg-green-100 text-green-700 text-[10px] font-bold px-2 py-1 rounded-full uppercase">Técnico</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-center font-bold text-gray-700">{{ $usuario->conversaciones_count }}</td>
                                <td class="px-6 py-4 text-center">
                                    @php $n = round($usuario->conversaciones_avg_nota, 1); @endphp
                                    @if($usuario->conversaciones_count > 0)
                                        <span class="font-bold {{ $n >= 7 ? 'text-green-500' : ($n >= 5 ? 'text-yellow-500' : 'text-red-500') }}">{{ $n }}</span>
                                    @else
                                        <span class="text-gray-300">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

    </main>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    @if($graficos)
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            // ── Grafico 1: Donut – Aprobados vs Suspensos ──
            new Chart(document.getElementById('graficoDonut').getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Aprobados (≥5)', 'Suspensos (<5)'],
                    datasets: [{
                        data: [
                            window.datosUsuario.donut.aprobados,
                            window.datosUsuario.donut.suspensos
                        ],
                        backgroundColor: ['#22c55e', '#ef4444'],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'right' } },
                    cutout: '65%'
                }
            });

            // ── Grafico 2: Barras+Línea – Evolucion Diaria ──
            new Chart(document.getElementById('graficoDiario').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: window.datosUsuario.diaria.labels,
                    datasets: [
                        {
                            label: 'Simulacros',
                            data: window.datosUsuario.diaria.totales,
                            backgroundColor: '#fbbf24',
                            order: 1
                        },
                        {
                            label: 'Nota media',
                            type: 'line',
                            data: window.datosUsuario.diaria.notas,
                            borderColor: '#6366f1',
                            backgroundColor: 'transparent',
                            pointBackgroundColor: '#6366f1',
                            yAxisID: 'y1',
                            order: 0
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y:  { beginAtZero: true, title: { display: true, text: 'Simulacros' }, grid: { borderDash: [5,5] } },
                        y1: { position: 'right', beginAtZero: true, max: 10, title: { display: true, text: 'Nota' }, grid: { display: false }, ticks: { callback: v => v + '/10' } }
                    },
                    plugins: { legend: { position: 'bottom' } }
                }
            });

            // ── Grafico 3: Barras+Línea – Rendimiento Mensual ──
            new Chart(document.getElementById('graficoMensual').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: window.datosUsuario.mensual.labels,
                    datasets: [
                        {
                            label: 'Simulacros',
                            data: window.datosUsuario.mensual.totales,
                            backgroundColor: '#f97316',
                            order: 1
                        },
                        {
                            label: 'Nota media',
                            type: 'line',
                            data: window.datosUsuario.mensual.notas,
                            borderColor: '#ff008b',
                            backgroundColor: 'transparent',
                            pointBackgroundColor: '#ff008b',
                            yAxisID: 'y1',
                            order: 0
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y:  { beginAtZero: true, title: { display: true, text: 'Simulacros' }, grid: { borderDash: [5,5] } },
                        y1: { position: 'right', beginAtZero: true, max: 10, title: { display: true, text: 'Nota' }, grid: { display: false }, ticks: { callback: v => v + '/10' } }
                    },
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        });
    </script>
    @endif

</x-app-layout>