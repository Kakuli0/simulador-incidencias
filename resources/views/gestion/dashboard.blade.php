<x-app-layout>
    <main class="py-8 px-6 space-y-6">
        <script>
            window.datosDashboard = {
                //Datos para el grafico de barras+línea: top 10 modos
                labels: {!! json_encode($chart_labels ?? []) !!},
                totales: {!! json_encode($chart_totales ?? []) !!},
                notas: {!! json_encode($chart_notas ?? []) !!},

                //Datos para el grafico de tarta: voz vs texto
                tipo: {
                    voz: {{ $chart_tipo['voz'] ?? 0 }},
                    texto: {{ $chart_tipo['texto'] ?? 0 }}
                },

                //Distribucion de Notas
                distribucion: {
                    labels: {!! json_encode(array_keys($distribucion_notas)) !!},
                    data: {!! json_encode(array_values($distribucion_notas)) !!}
                },

                //Evolucion Global
                evolucion: {
                    labels: {!! json_encode($evolucion_labels) !!},
                    data: {!! json_encode($evolucion_notas) !!}
                }
            };
        </script>

        <!-- Tarjetas de Resumen -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            <!-- Total simulacros hoy -->
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex flex-col items-center text-center">
                <span class="text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1">Simulacros Hoy</span>
                <span class="text-3xl font-extrabold text-blue-500">{{ $total_simulacros_hoy }}</span>
            </div>

            <!-- Total Usuarios -->
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex flex-col items-center text-center">
                <span class="text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1">Total Usuarios</span>
                <span class="text-3xl font-extrabold text-green-500">{{ $total_usuarios }}</span>
            </div>

            <!-- Total Simulacros -->
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex flex-col items-center text-center">
                <span class="text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1">Simulacros Totales</span>
                <span class="text-3xl font-extrabold text-purple-500">{{ $total_simulacros }}</span>
            </div>

            <!-- Total Modos -->
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex flex-col items-center text-center">
                <span class="text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1">Modos</span>
                <span class="text-3xl font-extrabold text-orange-500">{{ $total_modos }}</span>
            </div>

            <!-- Total PDFs -->
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex flex-col items-center text-center">
                <span class="text-[10px] font-bold uppercase tracking-widest text-gray-400 mb-1">Manuales PDF</span>
                <span class="text-3xl font-extrabold text-indigo-500">{{ $total_pdfs }}</span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Grafico Top 10 Modos -->
            <div class="lg:col-span-2 bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-6 flex items-center gap-2">
                    <span class="w-2 h-2 bg-blue-500 rounded-full"></span> Top 10 Modos Más Realizados
                </h3>
                <div class="relative h-80">
                    <canvas id="graficoModos"></canvas>
                </div>
            </div>

            <!-- Grafico Voz vs Texto -->
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-6 flex items-center gap-2">
                    <span class="w-2 h-2 bg-purple-500 rounded-full"></span> Distribución por Tipo
                </h3>
                <div class="relative h-80">
                    <canvas id="graficoTipo"></canvas>
                </div>
            </div>
            
            <!-- Grafico Ranking de Top Tecnicos -->
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6 flex flex-col">
                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-6 flex items-center gap-2">
                    <span class="w-2 h-2 bg-yellow-500 rounded-full"></span> Ranking Top 5 Técnicos
                </h3>
                <div class="flex-1 space-y-4">
                    @foreach($top_tecnicos as $index => $tecnico) <!-- Por cada técnico del top 5 -->
                        <div class="flex items-center justify-between p-3 rounded-2xl bg-gray-50 hover:bg-yellow-50 transition-colors">
                            <div class="flex items-center gap-3">
                                <span class="flex items-center justify-center w-8 h-8 rounded-full bg-white text-xs font-bold shadow-sm text-gray-500">#{{ $index + 1 }}</span>
                                <div class="flex flex-col">
                                    <span class="text-sm font-bold text-gray-800">{{ $tecnico->name }}</span>
                                    <span class="text-[10px] text-gray-400">{{ $tecnico->conversaciones_count }} simulacros</span>
                                </div>
                            </div>
                            <span class="text-lg font-black {{ $tecnico->conversaciones_avg_nota >= 7 ? 'text-green-500' : 'text-yellow-500' }}">
                                {{ number_format($tecnico->conversaciones_avg_nota, 1) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Grafico Distribucion de Notas -->
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-6 flex items-center gap-2">
                    <span class="w-2 h-2 bg-green-500 rounded-full"></span> Distribución de Calificaciones
                </h3>
                <div class="relative h-64">
                    <canvas id="graficoDistribucion"></canvas>
                </div>
            </div>

            <!-- Grafico Evolucion Global -->
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-6 flex items-center gap-2">
                    <span class="w-2 h-2 bg-red-500 rounded-full"></span> Evolución Global (Nota Media)
                </h3>
                <div class="relative h-64">
                    <canvas id="graficoEvolucion"></canvas>
                </div>
            </div>

        </div>

    </main>

    <!-- Footer de Navegacion Rápida -->
    <footer class="sticky bottom-0 w-full bg-white/80 backdrop-blur-md border-t border-gray-100 py-3 px-6 mt-12 z-40">
        <div class="max-w-7xl mx-auto flex justify-around items-center">
            <!-- Enlace al botón de usuarios especificos -->
            <a href="{{ route('gestion.ver_usuario_especifico') }}" title="Ver información específica de todos los usuarios" class="group flex flex-col items-center gap-1 transition-all duration-300 hover:-translate-y-1">
                <div class="w-10 h-10 flex items-center justify-center rounded-xl bg-gray-50 group-hover:bg-green-50 text-gray-400 group-hover:text-green-500 transition-all border border-transparent group-hover:border-green-100">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
                <span class="text-[9px] font-bold uppercase tracking-widest text-gray-400 group-hover:text-green-600">Usuarios</span>
            </a>

            <!-- Enlace al boton de simulacros -->
            <a href="{{ route('gestion.ver_simulacros') }}" title="Ver todos los simulacros realizados y su contenido" class="group flex flex-col items-center gap-1 transition-all duration-300 hover:-translate-y-1">
                <div class="w-10 h-10 flex items-center justify-center rounded-xl bg-gray-50 group-hover:bg-blue-50 text-gray-400 group-hover:text-blue-500 transition-all border border-transparent group-hover:border-blue-100">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </div>
                <span class="text-[9px] font-bold uppercase tracking-widest text-gray-400 group-hover:text-blue-600">Simulacros</span>
            </a>

            <!-- Enlace al boton de simulacros asignados -->
            <a href="#" title="Ver todas las asignaciones realizadas, por quién y para quién" class="group flex flex-col items-center gap-1 transition-all duration-300 hover:-translate-y-1">
                <div class="w-10 h-10 flex items-center justify-center rounded-xl bg-gray-50 group-hover:bg-purple-50 text-gray-400 group-hover:text-purple-500 transition-all border border-transparent group-hover:border-purple-100">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                    </svg>
                </div>
                <span class="text-[9px] font-bold uppercase tracking-widest text-gray-400 group-hover:text-purple-600">Asignar</span>
            </a>

            <!-- Enlace al boton de subir PDF -->
            <a href="{{ route('gestion.subirPDF') }}" title="Subir un PDF" class="group flex flex-col items-center gap-1 transition-all duration-300 hover:-translate-y-1">
                <div class="w-10 h-10 flex items-center justify-center rounded-xl bg-gray-50 group-hover:bg-orange-50 text-gray-400 group-hover:text-orange-500 transition-all border border-transparent group-hover:border-orange-100">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                </div>
                <span class="text-[9px] font-bold uppercase tracking-widest text-gray-400 group-hover:text-orange-600">PDFs</span>
            </a>

        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script> <!-- Chart.js -->
    <script src="{{ asset('js/dashboardGraficos.js') }}"></script> <!-- Dashboard -->
</x-app-layout>