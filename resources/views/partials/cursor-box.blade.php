<div x-show="hoverOpen"
    x-transition:enter="transition ease-out duration-150"
    x-transition:enter-start="opacity-0 scale-95"
    x-transition:enter-end="opacity-100 scale-100"
    x-cloak
    :style="`position: fixed; left: ${x + 16}px; top: ${y - 10}px; transform: translateY(-100%);`"
    class="w-[310px] bg-white rounded-[20px] z-50 pointer-events-none border border-[#E7EAF0] overflow-hidden"
    style="box-shadow: 0 8px 32px rgba(0,0,0,.12), 0 2px 8px rgba(0,0,0,.06);">

    <template x-if="selectedModo">
        <div>
            <!-- Sección del gráfico -->
            <div class="px-5 py-4">
                <div class="flex items-center gap-5">
                    <div class="flex-shrink-0 relative">
                        <svg width="90" height="90" viewBox="0 0 100 100">
                            <g transform="rotate(-90 50 50)">
                                <!-- Fondo gris -->
                                <circle cx="50" cy="50" r="35" fill="none" stroke="#F1F5F9" stroke-width="14"/>

                                <!-- Segmento 0: Sobresaliente -->
                                <circle cx="50" cy="50" r="35" fill="none" stroke-width="14"
                                    :stroke="getSegments()[0].color"
                                    :stroke-dasharray="getSegments()[0].dasharray"
                                    :stroke-dashoffset="getSegments()[0].dashoffset"
                                    stroke-linecap="butt"
                                    :style="getSegments()[0].valor === 0 ? 'display:none' : ''"
                                />

                                <!-- Segmento 1: Notable -->
                                <circle cx="50" cy="50" r="35" fill="none" stroke-width="14"
                                    :stroke="getSegments()[1].color"
                                    :stroke-dasharray="getSegments()[1].dasharray"
                                    :stroke-dashoffset="getSegments()[1].dashoffset"
                                    stroke-linecap="butt"
                                    :style="getSegments()[1].valor === 0 ? 'display:none' : ''"
                                />

                                <!-- Segmento 2: Suficiente -->
                                <circle cx="50" cy="50" r="35" fill="none" stroke-width="14"
                                    :stroke="getSegments()[2].color"
                                    :stroke-dasharray="getSegments()[2].dasharray"
                                    :stroke-dashoffset="getSegments()[2].dashoffset"
                                    stroke-linecap="butt"
                                    :style="getSegments()[2].valor === 0 ? 'display:none' : ''"
                                />

                                <!-- Segmento 3: Suspendido -->
                                <circle cx="50" cy="50" r="35" fill="none" stroke-width="14"
                                    :stroke="getSegments()[3].color"
                                    :stroke-dasharray="getSegments()[3].dasharray"
                                    :stroke-dashoffset="getSegments()[3].dashoffset"
                                    stroke-linecap="butt"
                                    :style="getSegments()[3].valor === 0 ? 'display:none' : ''"
                                />
                            </g>

                            <!-- Hueco interior blanco -->
                            <circle cx="50" cy="50" r="21" fill="white"/>

                            <!-- Total en el centro -->
                            <text x="50" y="47" text-anchor="middle" font-size="11" font-weight="800" fill="#1E293B" x-text="getModoStats().total || 0">0</text>
                            <text x="50" y="58" text-anchor="middle" font-size="7" font-weight="600" fill="#94A3B8">TOTAL</text>
                        </svg>
                    </div>

                    <!-- Leyenda lateral reactiva con toda la información visible -->
                    <div class="flex flex-col gap-2.5 flex-1">
                        <template x-for="seg in getSegments()" :key="seg.label">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full flex-shrink-0" :style="`background-color: ${seg.color}`"></span>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-[700] text-[#1E293B]" x-text="seg.label"></span>
                                        <span class="text-[11px] font-[800] ml-1 flex-shrink-0"
                                            :style="`color: ${seg.color}`"
                                            x-text="`${seg.valor} · ${seg.pct}%`">
                                        </span>
                                    </div>
                                    <!-- Barra de progreso -->
                                    <div class="h-[3px] bg-[#F1F5F9] rounded-full mt-0.5 overflow-hidden">
                                        <div class="h-full rounded-full"
                                            :style="`width: ${seg.pct}%; background-color: ${seg.color}`">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                </div>

                <!-- Total de simulacros del modo -->
                <p class="text-[10px] text-[#94A3B8] font-[600] mt-3 text-right"
                    x-text="getModoStats().total > 0
                        ? `${getModoStats().total} simulacro${getModoStats().total !== 1 ? 's' : ''} realizados`
                        : 'Sin simulacros realizados aún'">
                </p>
            </div>
        </div>
    </template>
</div>