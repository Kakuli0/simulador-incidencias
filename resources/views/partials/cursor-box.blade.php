<div x-show="hoverOpen"
    x-transition.opacity
    x-cloak
    :style="`position: fixed; left: ${x + 12}px; top: ${y + 12}px;`"
    class="min-w-[180px] max-w-xs bg-white rounded-xl shadow-lg z-50 pointer-events-none border border-gray-200 text-[#1E293B]">
    <template x-if="selectedModo">
        <div class="px-4 py-3">
            <p class="text-sm font-bold leading-tight" x-text="selectedModo.nombre"></p>
        </div>
    </template>
</div>