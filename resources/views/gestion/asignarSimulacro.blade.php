<x-app-layout>
    <div class="py-12 bg-[#d5f0ef] dark:bg-gray-900 min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <form id="form-asignar" action="{{ route('gestion.store_asignacion') }}" method="POST">
                @csrf
                <input type="hidden" name="user_id" id="user_id_hidden">
                <input type="hidden" name="modo_id" id="modo_id_hidden">

                
                <div class="flex justify-around mt-8">
                    <h1 class="text-3xl font-bold text-gray-800 dark:text-white mb-8">Asignar Simulacro</h1>
                <!--boton asignar-->
                    <button type="submit"
                        class="bg-[#08B1A9] text-white px-4 py-1 h-10 rounded-xl font-bold hover:bg-[#08B1A9]/80 transition-colors">
                        Asignar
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

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Columna de Modos -->
                    <div>
                        <h2 class="text-xl font-bold text-gray-700 dark:text-gray-300 mb-4 flex items-center gap-2">
                            <svg class="w-6 h-6 text-[#08B1A9]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 012-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v4M7 7h10">
                                </path>
                            </svg>
                            Seleccionar Modo
                        </h2>
                        <div class="space-y-4">
                            @forelse($modos as $modo)
                                <div onclick="seleccionarModo({{ $modo->id }}, this)"
                                    class="modo-card bg-white dark:bg-gray-800 p-4 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 hover:border-[#08B1A9] transition-all cursor-pointer group">
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <h3 class="font-bold text-gray-800 dark:text-white group-hover:text-[#08B1A9]">
                                                {{ $modo->nombre }}</h3>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 capitalize">
                                                {{ $modo->dificultad }}</p>
                                        </div>
                                        <span class="text-gray-300 dark:text-gray-600">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M9 5l7 7-7 7"></path>
                                            </svg>
                                        </span>
                                    </div>
                                </div>
                            @empty
                                <p class="text-gray-500 italic">No hay modos disponibles.</p>
                            @endforelse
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
                        <div class="space-y-4">
                            @forelse($tecnicos as $tecnico)
                                <div onclick="seleccionarTecnico({{ $tecnico->id }}, this)"
                                    class="tecnico-card bg-white dark:bg-gray-800 p-4 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 hover:border-[#08B1A9] transition-all cursor-pointer group">
                                    <div class="flex items-center gap-4">
                                        <div
                                            class="w-10 h-10 rounded-full bg-[#08B1A9]/10 text-[#08B1A9] flex items-center justify-center font-bold">
                                            {{ substr($tecnico->name, 0, 1) }}
                                        </div>
                                        <div>
                                            <h3 class="font-bold text-gray-800 dark:text-white group-hover:text-[#08B1A9]">
                                                {{ $tecnico->name }}</h3>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $tecnico->email }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <p class="text-gray-500 italic">No hay técnicos registrados.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
                
            </form>
        </div>
    </div>
    <script>
        function seleccionarModo(id, el) {
            document.getElementById('modo_id_hidden').value = id;

            document.querySelectorAll('.modo-card').forEach(card => {
                card.classList.remove('border-[#08B1A9]', 'bg-transparent');
                card.classList.add('border-gray-100', 'bg-white');
            });

            el.classList.add('border-[#08B1A9]', 'bg-transparent');
            el.classList.remove('border-gray-100', 'bg-white');
        }

        function seleccionarTecnico(id, el) {
            document.getElementById('user_id_hidden').value = id;

            document.querySelectorAll('.tecnico-card').forEach(card => {
                card.classList.remove('border-[#08B1A9]', 'bg-transparent');
                card.classList.add('border-gray-100', 'bg-white');
            });

            el.classList.add('border-[#08B1A9]', 'bg-transparent');
            el.classList.remove('border-gray-100', 'bg-white');
        }
        //eliminar mensaje de session a los 3 segundos
            setTimeout(() => {
        const error = document.getElementById('alert-error');
        const success = document.getElementById('alert-success');

        if (error) {
            error.style.transition = "opacity 0.5s";
            error.style.opacity = "0";
            setTimeout(() => error.remove(), 500);
        }

        if (success) {
            success.style.transition = "opacity 0.5s";
            success.style.opacity = "0";
            setTimeout(() => success.remove(), 500);
        }

        }, 3000);
    </script>
    </div>
</x-app-layout>