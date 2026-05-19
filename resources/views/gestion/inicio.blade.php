<x-app-layout>
    <!-- Contenido -->
    <main class="flex flex-col items-center justify-center mt-16 px-4 pb-12">
        <!-- mostrar grafico de datos la media de nota de empleados global y especifica -->
        @if (auth()->user()->rol == "admin")
            <div class="w-full mb-10 bg-white p-8 rounded-3xl shadow-xl border border-gray-100">
                <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-6">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-[#08B1A9]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                            Panel de Estadísticas
                        </h2>
                        <p class="text-gray-500 text-sm  mt-3 ms-10">Resumen de desempeño y medias de notas</p>
                    </div>                 

                    <div class="flex items-center gap-3 bg-gray-50 p-2 rounded-2xl border border-gray-100">
                        <label for="filtro_tecnico" class="text-sm font-medium text-gray-600 px-2">Comparar con:</label>
                        <select id="filtro_tecnico" class="bg-white border-none rounded-xl text-sm focus:ring-[#08B1A9] shadow-sm min-w-[200px]">
                            <option value="">Seleccionar Técnico</option>
                            @foreach($tecnicos as $tecnico)
                                <option value="{{ $tecnico->id }}">{{ $tecnico->name }}</option>
                            @endforeach
                        </select>
                    </div>
                   
                </div>  <!-- Info adicional -->
                    <div class="hidden lg:flex bg-gray-50 p-6 rounded-2xl border border-dashed border-gray-200 items-center justify-center text-center">
                        <p class="text-gray-400 text-sm italic">Use el filtro superior para ver el desempeño individual de cada miembro del equipo.</p>
                    </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                    <!-- Global Card -->
                    <!-- Total Técnicos Card -->
                    <div class="bg-gradient-to-br from-[#6e31cf] to-[#31f2eb] p-6 rounded-2xl text-white shadow-lg shadow-indigo-500/20 relative overflow-hidden group">
                        <div class="relative z-10">
                            <p class="text-white/80 text-sm font-medium uppercase tracking-wider">Total Técnicos</p>
                            <h3 class="text-5xl font-black mt-1">{{ $tecnicos->count() }}</h3>
                            <p class="text-sm mt-2 text-white/70">Técnicos activos en el sistema</p>
                        </div>
                        <svg class="absolute -right-4 -bottom-4 w-24 h-24 text-white/10 group-hover:scale-110 transition-transform" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                        </svg>
                    </div>
                    <div class="bg-gradient-to-br from-[#08B1A9] to-[#31f2eb] p-6 rounded-2xl text-white shadow-lg shadow-[#08B1A9]/20 relative overflow-hidden group">
                        <div class="relative z-10">
                            <p class="text-white/80 text-sm font-medium uppercase tracking-wider">Media Global</p>
                            <h3 id="media_global_val" class="text-5xl font-black mt-1">--</h3>
                            <p class="text-sm mt-2 text-white/70">Calculado sobre todos los técnicos</p>
                        </div>
                        <svg class="absolute -right-4 -bottom-6 w-24 h-24 text-white/30  group-hover:scale-110 transition-transform" fill="currentColor" viewBox="0 0 24 24"><path d="M16 6l2.29 2.29-4.88 4.88-4-4L2 16.59 3.41 18l6-6 4 4 6.3-6.29L22 12V6h-6z"/></svg>
                    </div>

                    <!-- Técnico Seleccionado Card -->
                    <div id="card_tecnico" class="bg-gradient-to-br from-[#31f2eb] to-[#07648f] p-6 rounded-2xl border border-gray-100 shadow-md transition-all duration-300 opacity-50">
                        <p class="text-white/80 text-sm font-medium uppercase tracking-wider" id="label_tecnico">Media Técnico</p>
                        <h3 id="media_tecnico_val" class="text-5xl font-black mt-1 text-white">--</h3>
                        <p id="nombre_tecnico_val" class="text-sm mt-2 text-white/70 font-semibold italic">Seleccione un técnico para comparar</p>
                    </div>

                   
                </div>

                <div class="w-full bg-gray-50 p-6 rounded-2xl border border-gray-100">
                    <h4 class="text-sm font-bold text-gray-700 mb-4 uppercase tracking-widest flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#08B1A9]"></span>
                        Comparativa de Notas por Usuario
                    </h4>
                    <div class="h-[300px] w-full">
                        <canvas id="chartNotas"></canvas>
                    </div>
                </div>
            </div>
        @endif

        <!-- Scripts de estadísticas: Carga de Chart.js y el controlador del dashboard -->
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        @vite(['resources/js/dashboard-estadisticas.js'])
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Inicializamos el dashboard pasando la URL de la ruta de Laravel para las estadísticas
                initDashboardEstadisticas({
                    statsUrl: "{{ route('gestion.estadisticas.data') }}"
                });
            });
        </script>



        <!-- Modos -->
        <div class="text-center mb-10">
            <h2 class="inline-block text-3xl font-extrabold text-gray-800 tracking-tight border-b-2 border-b-[#08B1A9] pb-1">
                Realizar Incidencia
            </h2>
            <p class="text-gray-500 mt-2 text-sm">
                Selecciona un modo para continuar
            </p>
        </div>
        <div class="w-full max-w-md flex flex-col gap-4">
            @forelse ($modos as $modo)
                <a href="{{route('gestion.realizar_simulacro', ['modo_id' => $modo->id])}}" class="group relative w-full bg-[#08B1A9] text-white font-semibold text-lg py-5 px-10 rounded-full shadow-lg shadow-[#08B1A9]/20 transition-all duration-300 hover:shadow-xl hover:shadow-[#08B1A9]/40 hover:-translate-y-1 flex items-center justify-between">
                    <span class="z-10">{{ $modo->nombre }}</span>
                    <span class="text-xs font-bold bg-white/20 px-3 py-1 rounded-full uppercase tracking-widest">{{ $modo->dificultad }}</span>
                </a>
            @empty
                <div class="bg-white dark:bg-gray-800 rounded-2xl p-8 text-center border-2 border-dashed border-gray-200 dark:border-gray-700 w-full">
                    <p class="text-gray-400 italic">No hay modos de simulacro creados todavía.</p>
                </div>
            @endforelse
        </div>
    </main>
</x-app-layout>