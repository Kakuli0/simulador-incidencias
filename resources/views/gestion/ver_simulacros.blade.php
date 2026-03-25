<x-app-layout>
    <div class="py-12 bg-[#d5f0ef] dark:bg-gray-900 min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="mt-6 flex justify-center items-center flex-col">
                <h1 class="text-6xl font-extrabold mb-2">Filtros</h1>
                {{-- Filtros --}}
                <div class="bg-white dark:bg-gray-800 p-5 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 flex items-center gap-4 mb-8">
                    <form action="{{ route('gestion.ver_simulacros') }}" method="GET" class="flex flex-wrap items-center gap-4 w-full">
                    <div class="flex-1 min-w-[200px]">
                        <label for="nombre_tecnico" class="block text-xs font-bold text-gray-500 uppercase mb-1">Nombre del tecnico</label>
                        <input type="text" name="nombre_tecnico" id="nombreTecnico" placeholder="Ej: Juan">
                    </div>
                    <div class="flex-1 min-w-[200px]">
                        <label for="nombre_simulacros" class="block text-xs font-bold text-gray-500 uppercase mb-1">Nombre del simulacro</label>
                        <select name="nombre_simulacros" id="nombreSimulacro" class="w-full border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-[#08B1A9] transition-all">
                            <option value="">Todos los simulacros</option>
                            {{-- @foreach ($modosDistintos as $modos)
                                <option value="{{$modos->id}}">{{$modos->nombre}}</option>
                            @endforeach --}}
                        </select>
                    </div>
                    <div class="flex-1 min-w-[200px]">
                        <label for="ordenar_notas" class="block text-xs font-bold text-gray-500 uppercase mb-1">Ordenas notas</label>
                        <select name="ordenar_notas" id="ordenarNotas" class="w-full border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-[#08B1A9] transition-all">
                            <option value="mayorNotas">De mayor a menor</option>
                            <option value="menorNotas">De menor a mayor</option>
                        </select>
                    </div>
                    <div class="flex gap-2 self-end">
                        <button type="submit" class="bg-[#08B1A9] text-white px-8 py-2.5 rounded-xl font-bold hover:bg-[#068a84] transition-all shadow-md">
                            Filtrar
                        </button>
                        <a href="{{ route('gestion.ver_simulacros') }}" class="bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 px-8 py-2.5 rounded-xl font-bold hover:bg-gray-200 dark:hover:bg-gray-600 transition-all">
                            Limpiar
                        </a>
                    </div>
                </form>
                </div>
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                ID
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Usuario
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Modo
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Transcripción
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Nota
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Observación
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Fecha
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200 dark:bg-gray-800 dark:divide-gray-700">
                        
                        {{-- Si no hay conversaciones registradas --}}
                        @if($conversaciones->isEmpty())
                            <tr>
                                <td colspan="7" class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                    No hay simulacros registrados.
                                </td>
                            </tr>
                        @else
                            {{-- Si hay conversaciones registradas --}}
                            @foreach ($conversaciones as $conversacion)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                        {{ $conversacion->id }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                        {{ $conversacion->user->name }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                        {{ $conversacion->modo->nombre }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                        {{ $conversacion->transcripcion }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                        {{ $conversacion->nota }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                        {{ $conversacion->observacion }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                        {{ $conversacion->created_at }}
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>