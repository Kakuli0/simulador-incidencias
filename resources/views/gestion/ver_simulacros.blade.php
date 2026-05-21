<x-app-layout>
    <div class="py-12 bg-transparent min-h-screen">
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
                <form action="{{ route('gestion.ver_simulacros') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-6">
                    <div>
                        <label for="nombre_tecnico" class="block text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] mb-2 ml-1">Técnico</label>
                        <input type="text" name="nombre_tecnico" id="nombreTecnico" value="{{ request('nombre_tecnico') }}" placeholder="Nombre..." class="w-full border border-[#E7EAF0] dark:border-gray-700 dark:bg-gray-900 text-[#1E293B] dark:text-gray-200 rounded-[14px] px-4 py-3 text-[14px] focus:ring-2 focus:ring-[#2F80FF] outline-none transition-all">
                    </div>
                    <div>
                        <label for="nombre_simulacros" class="block text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] mb-2 ml-1">Simulacro</label>
                        <select name="nombre_simulacros" id="nombreSimulacro" class="w-full border border-[#E7EAF0] dark:border-gray-700 dark:bg-gray-900 text-[#1E293B] dark:text-gray-200 rounded-[14px] px-4 py-3 text-[14px] focus:ring-2 focus:ring-[#2F80FF] outline-none transition-all cursor-pointer">
                            <option value="">Todos los modos</option>
                            @foreach ($modosDistintos as $modo)
                                <option value="{{ $modo->id }}" {{ request('nombre_simulacros') == $modo->id ? 'selected' : '' }}>{{ $modo->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ordenar_notas" class="block text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] mb-2 ml-1">Orden de Notas</label>
                        <select name="ordenar_notas" id="ordenarNotas" class="w-full border border-[#E7EAF0] dark:border-gray-700 dark:bg-gray-900 text-[#1E293B] dark:text-gray-200 rounded-[14px] px-4 py-3 text-[14px] focus:ring-2 focus:ring-[#2F80FF] outline-none transition-all cursor-pointer">
                            <option value="mayorNotas" {{ request('ordenar_notas') == 'mayorNotas' ? 'selected' : '' }}>De mayor a menor</option>
                            <option value="menorNotas" {{ request('ordenar_notas') == 'menorNotas' ? 'selected' : '' }}>De menor a mayor</option>
                        </select>
                    </div>
                    <div class="flex items-end gap-3">
                        <button type="submit" class="flex-1 bg-[#2F80FF] text-white py-3 px-6 rounded-[14px] font-[700] uppercase tracking-[.5px] text-[13px] hover:bg-[#2563EB] transition-all shadow-md hover:shadow-lg">
                            Filtrar
                        </button>
                        <a href="{{ route('gestion.ver_simulacros') }}" class="bg-[#F5F6F8] dark:bg-gray-700 text-[#64748B] px-5 py-3 rounded-[14px] hover:bg-[#E7EAF0] dark:hover:bg-gray-600 transition-all flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        </a>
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
                            @foreach ($conversaciones as $conversacion)
                                <tr class="hover:bg-[#F5F6F8] dark:hover:bg-gray-900/30 transition-colors group">
                                    <td class="px-6 py-6">
                                        <div class="flex items-center gap-4">
                                            <div class="w-10 h-10 rounded-full bg-[#2F80FF]/10 flex items-center justify-center text-[#2F80FF] font-[800] text-[15px]">
                                                {{ substr($conversacion->user->name, 0, 1) }}
                                            </div>
                                            <span class="text-[15px] font-[700] text-[#1E293B] dark:text-gray-200">{{ $conversacion->user->name }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-6">
                                        <a href="{{ route('gestion.transcripcion_mostrar', $conversacion->id) }}" class="text-[15px] font-[700] text-[#1E293B] hover:text-[#2F80FF] transition-colors flex items-center gap-2">
                                            {{ $conversacion->modo->nombre }}
                                            <svg class="w-4 h-4 opacity-0 group-hover:opacity-100 transition-opacity text-[#2F80FF]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                        </a>
                                        <span class="text-[12px] font-[600] text-[#64748B] block mt-1 uppercase tracking-[.5px]">{{ strtoupper($conversacion->modo->tipo) }}</span>
                                    </td>
                                    <td class="px-6 py-6">
                                        <span class="px-4 py-1.5 rounded-full text-[11px] font-[800] uppercase tracking-wider 
                                            {{ $conversacion->modo->dificultad === 'facil' ? 'bg-[#16A34A]/10 text-[#16A34A]' : '' }}
                                            {{ $conversacion->modo->dificultad === 'medio' ? 'bg-[#F4B400]/10 text-[#F4B400]' : '' }}
                                            {{ $conversacion->modo->dificultad === 'dificil' ? 'bg-[#EF4444]/10 text-[#EF4444]' : '' }}">
                                            {{ $conversacion->modo->dificultad }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-6">
                                        <div class="flex items-center gap-3">
                                            <span class="text-[20px] font-[800] {{ $conversacion->nota >= 5 ? 'text-[#1E293B] dark:text-gray-200' : 'text-[#EF4444]' }}">
                                                {{ number_format($conversacion->nota, 1) }}
                                            </span>
                                            <div class="w-16 h-2 bg-[#E7EAF0] dark:bg-gray-700 rounded-full overflow-hidden">
                                                <div class="h-full rounded-full {{ $conversacion->nota >= 5 ? 'bg-[#2F80FF]' : 'bg-[#EF4444]' }}" style="width: {{ $conversacion->nota * 10 }}%"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-6">
                                        <span class="text-[14px] font-[500] text-[#64748B] dark:text-gray-400">"{{ Str::limit($conversacion->observacion, 40) }}"</span>
                                    </td>
                                    <td class="px-6 py-6">
                                        <div class="text-[14px] font-[600] text-[#1E293B] dark:text-gray-200">
                                            {{ $conversacion->created_at->format('d/m/Y') }}
                                            <span class="block text-[12px] font-[500] text-[#64748B] mt-0.5">{{ $conversacion->created_at->format('H:i') }}</span>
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
                searching: true,
                initComplete: function(settings, json) {
                    document.getElementById('simulacrosTableGestion').classList.remove('opacity-0');
                }
            });
        });
    </script>

    <!-- Estilos personalizados para adaptar DataTables al tema -->
    <style>
        .dt-container { padding: 1.5rem 2rem; font-family: 'Montserrat', sans-serif; }
        .dt-search input { 
            border: 1px solid #E7EAF0 !important; 
            border-radius: 14px !important; 
            padding: 0.75rem 1.25rem !important;
            outline: none !important;
            transition: all 0.2s !important;
            font-size: 14px !important;
            color: #1E293B !important;
        }
        .dt-search input:focus { border-color: #2F80FF !important; box-shadow: 0 0 0 3px rgba(47, 128, 255, 0.15) !important; }
        .dt-length select {
            border: 1px solid #E7EAF0 !important;
            border-radius: 14px !important;
            padding: 0.5rem 2.5rem 0.5rem 1rem !important;
            font-size: 14px !important;
            color: #1E293B !important;
        }
        .dt-paging-button.current { 
            background: #2F80FF !important; 
            color: white !important; 
            border: none !important; 
            border-radius: 12px !important;
            font-weight: 800 !important;
            box-shadow: 0 4px 12px rgba(47, 128, 255, 0.3) !important;
        }
        .dt-paging-button:hover:not(.current) {
            background: #F5F6F8 !important;
            border: none !important;
            border-radius: 12px !important;
            color: #1E293B !important;
        }
        .dt-paging-button { border: none !important; font-weight: 600 !important; color: #64748B !important; }
        table.dataTable.no-footer { border-bottom: none !important; }
        .dt-info { color: #64748B !important; font-size: 13px !important; font-weight: 600 !important; }
        .dt-search label, .dt-length label { font-size: 13px !important; font-weight: 600 !important; color: #64748B !important; text-transform: uppercase; letter-spacing: 0.5px; }
    </style>
</x-app-layout>