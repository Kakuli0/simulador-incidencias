<x-app-layout>
    <div class="py-12">
        <!-- TÍTULO -->
        <div class="text-center mb-10">
            <h2 class="inline-block text-3xl font-extrabold text-gray-800 tracking-tight border-b-2 border-b-[#08B1A9] pb-1">
                Realizar Incidencia
            </h2>
            <p class="text-gray-500 mt-2 text-sm">
                Selecciona un modo para continuar
            </p>
        </div>
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 flex justify-center">
            
            <div class="w-full max-w-md flex flex-col gap-4">

                @if ($asignaciones->isNotEmpty())
                    @foreach ($asignaciones as $asignacion)
                        <a href="{{ route('tecnico.realizar_simulacro', ['modo_id' => $asignacion->modo->id]) }}" 
                           class="group relative w-full bg-[#08B1A9] text-white font-semibold text-lg py-5 px-10 rounded-full shadow-lg shadow-[#08B1A9]/20 transition-all duration-300 hover:shadow-xl hover:shadow-[#08B1A9]/40 hover:-translate-y-1 flex items-center justify-between">
                            <span class="z-10">{{ $asignacion->modo->nombre }}</span>
                            <span class="text-xs font-bold bg-white/20 px-3 py-1 rounded-full uppercase tracking-widest">{{ $asignacion->modo->dificultad }}</span>
                        </a>
                    @endforeach
                @else
                    <div class="text-center p-12 bg-gray-50 dark:bg-gray-800 rounded-xl border-2 border-dashed border-gray-100 dark:border-gray-700">
                        <p class="text-gray-400 italic">No tienes simulacros asignados pendientes.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>