<x-app-layout>
    <div class="py-12 bg-[#d5f0ef] min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            <!-- Boton Volver -->
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 text-[13px] font-[600] text-[#64748B] hover:text-[#2F80FF] dark:text-gray-400 dark:hover:text-[#2F80FF] transition-colors mb-6 group uppercase tracking-[.5px]">
                <svg class="w-4 h-4 transform group-hover:-translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
                Volver al panel principal
            </a>

            <!-- Filtros -->
            <div class="bg-white dark:bg-gray-800 p-8 rounded-[24px] border border-[#E7EAF0] dark:border-gray-700 mb-8" style="box-shadow: 0 4px 12px rgba(0,0,0,.04), 0 8px 24px rgba(0,0,0,.06);">
                <h2 class="text-lg font-[800] text-[#1E293B] uppercase tracking-[-1px] mb-6 flex items-center gap-2">
                    <svg class="w-5 h-5 text-[#2F80FF]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                    Filtrar resultados
                </h2>
                <form id="verSimulacrosFilterForm" action="{{ route('gestion.ver_simulacros') }}" method="GET" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="nombre_tecnico" class="block text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] mb-2 ml-1">Técnico</label>
                        <input type="text" name="nombre_tecnico" id="nombreTecnico" value="{{ request('nombre_tecnico') }}" placeholder="Técnico..." class="w-full border border-[#E7EAF0] dark:border-gray-700 dark:bg-gray-900 text-[#1E293B] dark:text-gray-200 rounded-[14px] px-4 py-3 text-[14px] focus:ring-2 focus:ring-[#2F80FF] outline-none transition-all">
                    </div>
                    <div>
                        <label for="nombre_simulacro" class="block text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] mb-2 ml-1">Simulacro</label>
                        <input type="text" name="nombre_simulacro" id="nombreSimulacro" value="{{ request('nombre_simulacro') }}" list="simulacrosDatalist" placeholder="Escribe o selecciona..." class="w-full border border-[#E7EAF0] dark:border-gray-700 dark:bg-gray-900 text-[#1E293B] dark:text-gray-200 rounded-[14px] px-4 py-3 text-[14px] focus:ring-2 focus:ring-[#2F80FF] outline-none transition-all">
                        <datalist id="simulacrosDatalist">
                            @foreach($modosDistintos as $modo)
                                <option value="{{ $modo->nombre }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label for="ordenar_notas" class="block text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] mb-2 ml-1">Ordenar notas</label>
                        <select name="ordenar_notas" id="ordenarNotas" class="w-full border border-[#E7EAF0] dark:border-gray-700 dark:bg-gray-900 text-[#1E293B] dark:text-gray-200 rounded-[14px] px-4 py-3 text-[14px] focus:ring-2 focus:ring-[#2F80FF] outline-none transition-all">
                            <option value="">Recientes</option>
                            <option value="mayorNotas" {{ request('ordenar_notas') === 'mayorNotas' ? 'selected' : '' }}>Mayor a menor</option>
                            <option value="menorNotas" {{ request('ordenar_notas') === 'menorNotas' ? 'selected' : '' }}>Menor a mayor</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <button type="button" id="verSimulacrosClearFilters" class="w-full bg-[#F5F6F8] dark:bg-gray-700 text-[#64748B] px-5 py-3 rounded-[14px] hover:bg-[#E7EAF0] dark:hover:bg-gray-600 transition-all flex items-center justify-center font-[600] uppercase tracking-[.5px] text-[13px] gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                            Limpiar filtros
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tabla de Resultados -->
            <div class="bg-white dark:bg-gray-800 rounded-[24px] overflow-hidden border border-[#E7EAF0] dark:border-gray-700" style="box-shadow: 0 4px 12px rgba(0,0,0,.04), 0 8px 24px rgba(0,0,0,.06);">
                <div class="overflow-x-auto p-4">
                    <table id="simulacrosTableGestion" class="min-w-full divide-y divide-[#E7EAF0] dark:divide-gray-700 opacity-0 transition-opacity duration-300">
                        <thead>
                            <tr>
                                <th class="px-6 py-5 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Técnico</th>
                                <th class="px-6 py-5 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Simulacro</th>
                                <th class="px-6 py-5 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Dificultad</th>
                                <th class="px-6 py-5 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Nota</th>
                                <th class="px-6 py-5 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Observación</th>
                                <th class="px-6 py-5 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Fecha</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7EAF0] dark:divide-gray-700 bg-white dark:bg-gray-800">
                            <!-- DataTables server-side inyectará las filas aquí -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Script de DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.8/css/dataTables.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.3.8/js/dataTables.min.js"></script>
    <script src="{{ asset('js/datatables-gestion.js') }}"></script>

    <!-- Estilos personalizados para adaptar DataTables al tema -->
    <link rel="stylesheet" href="{{ asset('css/datatables.css') }}">
</x-app-layout>