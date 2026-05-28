<x-app-layout>
    <!-- Contenido -->
    <main class="flex flex-col items-center justify-center mt-16 px-4 pb-12">
        <!-- Modos -->
        <div class="text-center mb-12">
            <h2 class="inline-block text-[28px] font-[900] text-[#1E293B] uppercase tracking-[-1px] border-b-[3px] border-b-[#2F80FF] pb-2">
                Realizar Incidencia
            </h2>
            <p class="text-[#64748B] mt-4 text-[15px] font-[600]">
                Selecciona un modo para continuar
            </p>
        </div>
        <script>
            window.statsPorModo = @json($estadisticasPorModo);
        </script>
        <div x-data="{
            hoverOpen: false,
            x: 0,
            y: 0,
            selectedModo: null,
            statsPorModo: window.statsPorModo,
            setHover(dataset) {
                this.selectedModo = {
                    id: parseInt(dataset.modoId),
                    nombre: dataset.modoNombre,
                    dificultad: dataset.modoDificultad,
                    tipo: dataset.modoTipo
                };
                this.hoverOpen = true;
            },
            clearHover() {
                this.hoverOpen = false;
                this.selectedModo = null;
            },
            getModoStats() {
                if (!this.selectedModo) return { sobresaliente: 0, notable: 0, suficiente: 0, suspendido: 0, total: 0 };
                return this.statsPorModo[this.selectedModo.id] || { sobresaliente: 0, notable: 0, suficiente: 0, suspendido: 0, total: 0 };
            },
            getSegments() {
                const stats = this.getModoStats();
                const total = stats.total || 0;
                const r = 35;
                const C = 2 * Math.PI * r;
                const defs = [
                    { label: 'Sobresaliente', rango: '9\u201310',  key: 'sobresaliente', color: '#16A34A' },
                    { label: 'Notable',       rango: '7\u20138.9', key: 'notable',       color: '#2F80FF' },
                    { label: 'Suficiente',    rango: '5\u20136.9', key: 'suficiente',    color: '#F4B400' },
                    { label: 'Suspendido',    rango: '0\u20134.9', key: 'suspendido',    color: '#EF4444' },
                ];
                let cumStart = 0;
                return defs.map(d => {
                    const valor = stats[d.key] || 0;
                    const fraction = total > 0 ? valor / total : 0;
                    const segLen = fraction * C;
                    const pct = Math.round(fraction * 1000) / 10;
                    const result = {
                        label: d.label, rango: d.rango, valor, color: d.color,
                        dasharray: `${segLen.toFixed(2)} ${(C - segLen).toFixed(2)}`,
                        dashoffset: `${(-cumStart * C).toFixed(2)}`,
                        pct, total
                    };
                    cumStart += fraction;
                    return result;
                });
            }
        }" class="w-full max-w-lg flex flex-col gap-5">
            @forelse ($modos as $modo)
                <a href="{{ route('gestion.realizar_simulacro', ['modo_id' => $modo->id]) }}"
                   data-modo-id="{{ $modo->id }}"
                   data-modo-nombre="{{ $modo->nombre }}"
                   data-modo-dificultad="{{ $modo->dificultad }}"
                   data-modo-tipo="{{ $modo->tipo }}"
                   @mouseenter="setHover($event.currentTarget.dataset)"
                   @mouseleave="clearHover()"
                   @mousemove="x = $event.clientX; y = $event.clientY"
                   class="group relative w-full bg-white text-[#1E293B] font-[800] text-[16px] uppercase tracking-[.5px] py-6 px-8 rounded-[24px] border border-[#E7EAF0] transition-all duration-300 hover:border-[#2F80FF] flex items-center justify-between"
                   style="box-shadow: 0 4px 12px rgba(0,0,0,.04), 0 8px 24px rgba(0,0,0,.06);">
                    <div class="flex items-center gap-4 z-10">
                        <div class="w-12 h-12 rounded-[14px] bg-[#2F80FF]/10 flex items-center justify-center text-[#2F80FF] transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <span>{{ $modo->nombre }}</span>
                    </div>
                    <span class="text-[11px] font-[800] px-4 py-2 rounded-full uppercase tracking-widest
                        {{ $modo->dificultad === 'facil' ? 'bg-[#16A34A]/10 text-[#16A34A]' : '' }}
                        {{ $modo->dificultad === 'medio' ? 'bg-[#F4B400]/10 text-[#F4B400]' : '' }}
                        {{ $modo->dificultad === 'dificil' ? 'bg-[#EF4444]/10 text-[#EF4444]' : '' }}">
                        {{ $modo->dificultad }}
                    </span>
                </a>
            @empty
                <div class="bg-white dark:bg-gray-800 rounded-[24px] p-8 text-center border-2 border-dashed border-[#E7EAF0] dark:border-gray-700 w-full" style="box-shadow: 0 4px 12px rgba(0,0,0,.04), 0 8px 24px rgba(0,0,0,.06);">
                    <p class="text-[#64748B] font-[600] text-[14px]">No hay modos de simulacro creados todavía.</p>
                </div>
            @endforelse

            <!-- Cuadro blanco: parcial reutilizable -->
            @include('partials.cursor-box')
        </div>
    </main>

</x-app-layout>