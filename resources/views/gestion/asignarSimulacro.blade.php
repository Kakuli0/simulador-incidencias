<x-app-layout>
    <div class="py-12 bg-[#d5f0ef] dark:bg-gray-900 min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="flex justify-between items-center mb-8">
                <h1 class="text-3xl font-bold text-gray-800 dark:text-white">Asignar Simulacro</h1>
                <button type="submit" form="form-asignar" class="bg-[#08B1A9] text-white px-6 py-3 rounded-xl font-bold hover:bg-[#08B1A9]/80 transition-colors shadow-md hover:shadow-lg flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    Asignar Seleccionados
                </button>
            </div>

            @if(session('error'))
                <div id="alert-error" class="mb-4 p-4 bg-red-100 text-red-800 rounded-lg">
                    {{ session('error') }}
                </div>
            @endif

            @if(session('success'))
                <div id="alert-success" class="mb-4 p-4 bg-green-100 text-green-800 rounded-lg">
                    {{ session('success') }}
                </div>
            @endif
            <!-- Formulario GET para los filtros -->
            <form action="{{ route('gestion.asignarSimulacro') }}" method="GET" class="mb-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Columna de Modos -->
                    <div>
                        <h2 class="text-xl font-bold text-gray-700 dark:text-gray-300 mb-4 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <svg class="w-6 h-6 text-[#08B1A9]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 012-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v4M7 7h10">
                                    </path>
                                </svg>
                                Seleccionar Modo
                            </div>
                        </h2>
                        
                        <!-- Buscador de Modos -->
                        <div class="flex mb-4">
                            <input type="text" name="filtro_simulacro" id="filtro_simulacro" placeholder="Buscar modo de simulacro..." class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:outline-none focus:border-[#08B1A9] text-sm" value="{{ request('filtro_simulacro') }}">
                            <button type="submit" class="px-4 py-2 bg-[#08B1A9] text-white rounded-lg ml-2 hover:bg-[#08B1A9]/80 transition-colors" title="Filtrar simulacro">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </button>
                        </div>
                        <div class="space-y-4">
                            @forelse($modos as $modo)
                                <label class="block cursor-pointer group">
                                    <input type="checkbox" name="modos[]" value="{{ $modo->id }}" form="form-asignar" class="hidden peer">
                                    <div class="bg-white dark:bg-gray-800 p-4 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 transition-all peer-checked:border-[#08B1A9] peer-checked:bg-[#08B1A9]/5 hover:border-[#08B1A9]/50">
                                        <div class="flex justify-between items-center">
                                            <div>
                                                <h3 class="font-bold text-gray-800 dark:text-white peer-checked:text-[#08B1A9]">
                                                    {{ $modo->nombre }}</h3>
                                                <p class="text-xs text-gray-500 dark:text-gray-400 capitalize">
                                                    {{ $modo->dificultad }}</p>
                                            </div>
                                            <span class="text-gray-300 dark:text-gray-600 peer-checked:text-[#08B1A9]">
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" class="peer-checked:hidden" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                            </span>
                                        </div>
                                    </div>
                                </label>
                            @empty
                                <p class="text-gray-500 italic">No hay modos disponibles.</p>
                            @endforelse
                            <div class="text-center pt-4">
                                <p class="text-gray-400 text-2xl tracking-widest">· · ·</p>
                            </div>
                        </div>
                    </div>

                    <!-- Columna de Técnicos -->
                    <div>
                        <h2 class="text-xl font-bold text-gray-700 dark:text-gray-300 mb-4 flex items-center gap-2">
                            <svg class="w-6 h-6 text-[#08B1A9]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                            Seleccionar Técnico
                        </h2>

                        <!-- Buscador de Técnicos -->
                        <div class="flex mb-4">
                            <input type="text" name="filtro_tecnico" id="filtro_tecnico" placeholder="Buscar técnico..." class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:outline-none focus:border-[#08B1A9] text-sm" value="{{ request('filtro_tecnico') }}">
                            <button type="submit" class="px-4 py-2 bg-[#08B1A9] text-white rounded-lg ml-2 hover:bg-[#08B1A9]/80 transition-colors" title="Filtrar técnico">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </button>
                        </div>
                        <div class="space-y-4">
                            @forelse($tecnicos as $tecnico)
                                <label class="block cursor-pointer group">
                                    <input type="checkbox" name="tecnicos[]" value="{{ $tecnico->id }}" form="form-asignar" class="hidden peer">
                                    <div class="bg-white dark:bg-gray-800 p-4 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 transition-all peer-checked:border-[#08B1A9] peer-checked:bg-[#08B1A9]/5 hover:border-[#08B1A9]/50">
                                        <div class="flex justify-between items-center">
                                            <div>
                                                <h3 class="font-bold text-gray-800 dark:text-white peer-checked:text-[#08B1A9]">
                                                    {{ $tecnico->name }}</h3>
                                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                                    {{ $tecnico->email }}</p>
                                            </div>
                                            <span class="text-gray-300 dark:text-gray-600 peer-checked:text-[#08B1A9]">
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" class="peer-checked:hidden" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                            </span>
                                        </div>
                                    </div>
                                </label>
                            @empty
                                <p class="text-gray-500 italic">No hay técnicos registrados.</p>
                            @endforelse
                            <div class="text-center pt-4">
                                <p class="text-gray-400 text-2xl tracking-widest">· · ·</p>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Formulario POST para guardar la asignación -->
            <form id="form-asignar" action="{{ route('gestion.store_asignacion') }}" method="POST">
                @csrf
            </form>
        </div>
    </div>
    <script src="{{ asset('js/asignar_simulacro.js') }}"></script>
</x-app-layout>