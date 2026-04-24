<x-app-layout>
    <!-- Contenido -->
    <main class="flex flex-col items-center justify-center mt-16 px-4 pb-12">
        <!-- Modos -->
        <div class="w-full max-w-md flex flex-col gap-4">
            @forelse ($modos as $modo)
                <a href="{{route('gestion.realizar_simulacro', ['modo_id' => $modo->id])}}" class="group relative w-full bg-[#08B1A9] text-white font-semibold text-lg py-6 px-8 rounded transition-all duration-300 hover:shadow-xl hover:-translate-y-1 flex items-center justify-between">
                    <span class="flex justify-center z-10">{{ $modo->nombre }}</span>
                    <span class="text-xs opacity-50">{{ $modo->dificultad }}</span>
                </a>
            @empty
                <div class="bg-white dark:bg-gray-800 rounded-2xl p-8 text-center border-2 border-dashed border-gray-200 dark:border-gray-700 w-full">
                    <p class="text-gray-400 italic">No hay modos de simulacro creados todavía.</p>
                </div>
            @endforelse
        </div>
    </main>
</x-app-layout>