<!-- Por cada modo de simulacro, se muestra una tarjeta -->
@forelse($modos as $modo)
    <div onclick="openModoModal({{ $modo->id }})" class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden flex flex-col transition-all hover:shadow-xl hover:-translate-y-1 group cursor-pointer">

        <!-- Cabecera de la Tarjeta (Modo) -->
        <div class="p-6 bg-[#181818] text-white relative h-[110px]">
            <div class="flex justify-between items-start">
                <div class="min-w-0 flex-1 pr-4">
                    <div class="flex gap-2">
                        <span class="text-xs font-bold uppercase tracking-widest px-2 py-1 rounded bg-white/10 text-[#08B1A9]">
                            {{ $modo->dificultad }}
                        </span>
                        <span class="text-xs font-bold uppercase tracking-widest px-2 py-1 rounded bg-white/20 text-white/80">
                            {{ $modo->tipo }}
                        </span>
                    </div>
                    <h3 class="text-2xl font-bold mt-2 text-white group-hover:text-[#08B1A9] transition-colors truncate" title="{{ $modo->nombre }}">{{ $modo->nombre }}</h3>
                </div>
                <div class="flex gap-2 flex-shrink-0">

                    <!-- Boton Eliminar -->
                    <button onclick="deleteModo(event, {{ $modo->id }})" class="text-gray-400 hover:text-red-500 transition-colors" title="Eliminar modo">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Cuerpo de la Tarjeta -->
        <div class="p-6 flex-1 flex flex-col justify-between">
            <div class="mb-4 relative h-[60px]">
                <h4 class="text-xs font-bold text-gray-400 uppercase mb-2">Descripcion</h4>
                <p class="text-gray-600 dark:text-gray-300 text-sm leading-relaxed italic line-clamp-2">
                    "{{ $modo->descripcion }}"
                </p>
            </div>

            <div class="pt-4 border-t border-gray-50 dark:border-gray-700 mt-auto relative h-[50px]">
                <h4 class="text-xs font-bold text-gray-400 uppercase mb-2">Prompt configurado:</h4>
                <p class="text-xs text-gray-500 truncate">
                    @if($modo->tipo === 'texto')
                        @php
                            $json = preg_replace('/^```json|```$/m', '', $modo->prompt);
                            $data = json_decode($json, true);
                        @endphp
                        {{ $data['preguntas'][0]['pregunta'] ?? 'Sin preguntas configuradas' }}
                    @else
                        {{ $modo->prompt }}
                    @endif
                </p>
            </div>
        </div>
    </div>
@empty
    <div class="col-span-full bg-white dark:bg-gray-800 rounded-2xl p-12 text-center border-2 border-dashed border-gray-200 dark:border-gray-700">
        <p class="text-gray-400 text-lg italic">No hay modos de simulacro configurados todavía.</p>
    </div>
@endforelse
