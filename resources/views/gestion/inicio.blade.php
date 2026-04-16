<x-app-layout>
    <!-- Contenido -->
    <main class="flex flex-col items-center justify-center mt-16 px-4 pb-12">
        <!-- Modos -->
        <div class="w-full max-w-md flex flex-col gap-4">
            @if ($modos)
                @foreach ($modos as $modo)
                    <a href="{{route('gestion.realizar_simulacro', ['modo_id' => $modo->id])}}" class="group relative w-full bg-[#08B1A9] text-white font-semibold text-lg py-6 px-8 rounded transition-all duration-300 hover:shadow-xl hover:-translate-y-1 flex items-center justify-between">
                        <span class="flex justify-center z-10">{{ $modo->nombre }}</span>
                        <span class="text-xs opacity-50">{{ $modo->dificultad }}</span>
                    </a>
                @endforeach
            @else
                <p class="text-center text-gray-500 italic">No hay modos creados</p>
            @endif
        </div>
    </main>
</x-app-layout>