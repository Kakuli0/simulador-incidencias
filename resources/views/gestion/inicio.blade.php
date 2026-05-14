<x-app-layout>
    <!-- Contenido -->
    <main class="flex flex-col items-center justify-center mt-16 px-4 pb-12">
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