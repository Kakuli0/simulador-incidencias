<x-app-layout>
    <div class="py-12">
        <!-- TÍTULO -->
        <div class="text-center mb-12">
            <h2 class="inline-block text-[28px] font-[900] text-[#1E293B] uppercase tracking-[-1px] border-b-[3px] border-b-[#2F80FF] pb-2">
                Realizar Incidencia
            </h2>
            <p class="text-[#64748B] mt-4 text-[15px] font-[600]">
                Selecciona un modo para continuar
            </p>
        </div>
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 flex justify-center">
            
            <div class="w-full max-w-lg flex flex-col gap-5">

                @if ($asignaciones->isNotEmpty())
                    @foreach ($asignaciones as $asignacion)
                        <a href="{{ route('tecnico.realizar_simulacro', ['modo_id' => $asignacion->modo->id]) }}" 
                           class="group relative w-full bg-white text-[#1E293B] font-[800] text-[16px] uppercase tracking-[.5px] py-6 px-8 rounded-[24px] border border-[#E7EAF0] transition-all duration-300 hover:border-[#2F80FF] flex items-center justify-between" style="box-shadow: 0 4px 12px rgba(0,0,0,.04), 0 8px 24px rgba(0,0,0,.06);">
                            <div class="flex items-center gap-4 z-10">
                                <div class="w-12 h-12 rounded-[14px] bg-[#2F80FF]/10 flex items-center justify-center text-[#2F80FF] group-hover:bg-[#2F80FF] group-hover:text-white transition-colors">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                </div>
                                <span>{{ $asignacion->modo->nombre }}</span>
                            </div>
                            <span class="text-[11px] font-[800] px-4 py-2 rounded-full uppercase tracking-widest
                                {{ $asignacion->modo->dificultad === 'facil' ? 'bg-[#16A34A]/10 text-[#16A34A]' : '' }}
                                {{ $asignacion->modo->dificultad === 'medio' ? 'bg-[#F4B400]/10 text-[#F4B400]' : '' }}
                                {{ $asignacion->modo->dificultad === 'dificil' ? 'bg-[#EF4444]/10 text-[#EF4444]' : '' }}">
                                {{ $asignacion->modo->dificultad }}
                            </span>
                        </a>
                    @endforeach
                @else
                    <div class="bg-white dark:bg-gray-800 rounded-[24px] p-8 text-center border-2 border-dashed border-[#E7EAF0] dark:border-gray-700 w-full" style="box-shadow: 0 4px 12px rgba(0,0,0,.04), 0 8px 24px rgba(0,0,0,.06);">
                        <p class="text-[#64748B] font-[600] text-[14px]">No tienes simulacros asignados pendientes.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>