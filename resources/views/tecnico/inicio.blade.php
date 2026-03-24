<x-app-layout>
    <div class="py-12">
        <!-- TÍTULO -->
        <div class="text-center mb-10">
            <h2 class="inline-block text-3xl font-extrabold text-gray-800 tracking-tight border-b-4  border-b-[#08B1A9] pb-1">
                Realizar Incidencia
            </h2>
            <p class="text-gray-500 mt-2 text-sm">
                Selecciona un modo para continuar
            </p>
        </div>
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 flex justify-center">
            
            <div class="w-full max-w-md flex flex-col gap-4">

                @if ($modos)
                    @foreach ($modos as $modo)
                        <a href="#" class="group relative w-full bg-[#08B1A9] text-white font-semibold text-lg py-6 px-8 rounded transition-all duration-300 hover:shadow-xl hover:-translate-y-1 flex items-center justify-between">
                            <span class="flex justify-center z-10">{{ $modo->nombre }}</span>
                        </a>
                    @endforeach
                @else
                    <p class="text-center text-gray-500 italic">No hay modos creados</p>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>