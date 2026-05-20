<x-app-layout>
    <div class="py-12 bg-[#d5f0ef] dark:bg-gray-900 min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            <!-- Boton Volver -->
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-[#08B1A9] dark:text-gray-400 dark:hover:text-[#08B1A9] transition-colors mb-6 group">
                <svg class="w-4 h-4 transform group-hover:-translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
                Volver al panel principal
            </a>

            <!-- Filtros -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 mb-8">
                <h2 class="text-xs font-bold text-[#08B1A9] uppercase tracking-widest mb-4 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                    Filtrar resultados
                </h2>
                <form action="{{ route('gestion.ver_simulacros') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-6">
                    <div>
                        <label for="nombre_tecnico" class="block text-[10px] font-bold text-gray-400 uppercase mb-1 ml-1">Técnico</label>
                        <input type="text" name="nombre_tecnico" id="nombreTecnico" value="{{ request('nombre_tecnico') }}" placeholder="Nombre..." class="w-full border border-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 rounded-xl px-4 py-2 text-sm focus:ring-2 focus:ring-[#08B1A9] outline-none transition-all">
                    </div>
                    <div>
                        <label for="nombre_simulacros" class="block text-[10px] font-bold text-gray-400 uppercase mb-1 ml-1">Simulacro</label>
                        <select name="nombre_simulacros" id="nombreSimulacro" class="w-full border border-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 rounded-xl px-4 py-2 text-sm focus:ring-2 focus:ring-[#08B1A9] outline-none transition-all cursor-pointer">
                            <option value="">Todos los modos</option>
                            @foreach ($modosDistintos as $modo)
                                <option value="{{ $modo->id }}" {{ request('nombre_simulacros') == $modo->id ? 'selected' : '' }}>{{ $modo->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ordenar_notas" class="block text-[10px] font-bold text-gray-400 uppercase mb-1 ml-1">Orden de Notas</label>
                        <select name="ordenar_notas" id="ordenarNotas" class="w-full border border-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 rounded-xl px-4 py-2 text-sm focus:ring-2 focus:ring-[#08B1A9] outline-none transition-all cursor-pointer">
                            <option value="mayorNotas" {{ request('ordenar_notas') == 'mayorNotas' ? 'selected' : '' }}>De mayor a menor</option>
                            <option value="menorNotas" {{ request('ordenar_notas') == 'menorNotas' ? 'selected' : '' }}>De menor a mayor</option>
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="flex-1 bg-[#08B1A9] text-white py-2 rounded-xl font-bold hover:bg-[#068a84] transition-all shadow-sm text-sm">
                            Filtrar
                        </button>
                        <a href="{{ route('gestion.ver_simulacros') }}" class="bg-gray-50 dark:bg-gray-700 text-gray-400 px-4 py-2 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-600 transition-all">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        </a>
                    </div>
                </form>
            </div>

            <!-- Tabla de Resultados -->
            <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700">
                <div class="overflow-x-auto">
                    <table id="simulacrosTableGestion" class="min-w-full divide-y divide-gray-100 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-900/50">
                            <tr>
                                <th class="px-6 py-4 text-left text-[10px] font-black text-gray-400 uppercase tracking-widest">Técnico</th>
                                <th class="px-6 py-4 text-left text-[10px] font-black text-gray-400 uppercase tracking-widest">Simulacro</th>
                                <th class="px-6 py-4 text-left text-[10px] font-black text-gray-400 uppercase tracking-widest">Dificultad</th>
                                <th class="px-6 py-4 text-left text-[10px] font-black text-gray-400 uppercase tracking-widest">Nota</th>
                                <th class="px-6 py-4 text-left text-[10px] font-black text-gray-400 uppercase tracking-widest">Observación</th>
                                <th class="px-6 py-4 text-left text-[10px] font-black text-gray-400 uppercase tracking-widest">Fecha</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 dark:divide-gray-700 bg-white dark:bg-gray-800">
                            @foreach ($conversaciones as $conversacion)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-900/30 transition-colors group">
                                    <td class="px-6 py-5">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-full bg-[#08B1A9]/10 flex items-center justify-center text-[#08B1A9] font-bold text-xs">
                                                {{ substr($conversacion->user->name, 0, 1) }}
                                            </div>
                                            <span class="text-sm font-bold text-gray-700 dark:text-gray-200">{{ $conversacion->user->name }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5">
                                        <a href="{{ route('gestion.transcripcion_mostrar', $conversacion->id) }}" class="text-sm font-bold text-[#08B1A9] hover:text-[#068a84] transition-colors flex items-center gap-2">
                                            {{ $conversacion->modo->nombre }}
                                            <svg class="w-4 h-4 opacity-0 group-hover:opacity-100 transition-opacity" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                        </a>
                                        <span class="text-[10px] text-gray-400 block mt-0.5">{{ strtoupper($conversacion->modo->tipo) }}</span>
                                    </td>
                                    <td class="px-6 py-5">
                                        <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider 
                                            {{ $conversacion->modo->dificultad === 'facil' ? 'bg-emerald-50 text-emerald-600' : '' }}
                                            {{ $conversacion->modo->dificultad === 'medio' ? 'bg-amber-50 text-amber-600' : '' }}
                                            {{ $conversacion->modo->dificultad === 'dificil' ? 'bg-rose-50 text-rose-600' : '' }}">
                                            {{ $conversacion->modo->dificultad }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-5">
                                        <div class="flex items-center gap-2">
                                            <span class="text-lg font-black {{ $conversacion->nota >= 5 ? 'text-gray-700 dark:text-gray-200' : 'text-rose-500' }}">
                                                {{ number_format($conversacion->nota, 1) }}
                                            </span>
                                            <div class="w-12 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                                                <div class="h-full {{ $conversacion->nota >= 5 ? 'bg-[#08B1A9]' : 'bg-rose-500' }}" style="width: {{ $conversacion->nota * 10 }}%"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5">
                                        <span class="text-sm text-gray-500 dark:text-gray-400 italic">"{{ Str::limit($conversacion->observacion, 40) }}"</span>
                                    </td>
                                    <td class="px-6 py-5">
                                        <div class="text-xs text-gray-500 dark:text-gray-400 font-medium">
                                            {{ $conversacion->created_at->format('d/m/Y') }}
                                            <span class="block text-[10px] opacity-60">{{ $conversacion->created_at->format('H:i') }}</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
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
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            let table = new DataTable('#simulacrosTableGestion', {
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
                },
                responsive: true,
                searching: true 
            });
        });
    </script>

    <!-- Estilos personalizados para adaptar DataTables al tema -->
    <style>
        .dt-container { padding: 1rem 1.5rem; font-family: inherit; }
        .dt-search input { 
            border: 1px solid #f3f4f6 !important; 
            border-radius: 0.75rem !important; 
            padding: 0.5rem 1rem !important;
            outline: none !important;
            transition: all 0.2s !important;
        }
        .dt-search input:focus { border-color: #08B1A9 !important; box-shadow: 0 0 0 2px rgba(8, 177, 169, 0.2) !important; }
        .dt-length select {
            border: 1px solid #f3f4f6 !important;
            border-radius: 0.5rem !important;
            padding: 0.25rem 2rem 0.25rem 0.5rem !important;
        }
        .dt-paging-button.current { 
            background: #08B1A9 !important; 
            color: white !important; 
            border: none !important; 
            border-radius: 0.5rem !important;
            font-weight: bold !important;
        }
        .dt-paging-button:hover:not(.current) {
            border: none !important;
            border-radius: 0.5rem !important;
            color: #374151 !important;
        }
        .dt-paging-button { border: none !important; }
        table.dataTable.no-footer { border-bottom: none !important; }
        .dt-info { color: #9ca3af !important; font-size: 0.875rem !important; }
    </style>
</x-app-layout>