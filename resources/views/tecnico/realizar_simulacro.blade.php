<x-app-layout>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100 uppercase font-black text-center text-3xl">
                    Iniciando simulacro: {{ $modo->nombre }}
                </div>
            </div>

            <!-- RESULTADO IA -->
            <div class="mt-6 bg-white p-6 rounded shadow">
                <h2 class="text-xl font-bold mb-4">Simulacro generado</h2>

                <div style="white-space: pre-line;">
                    {{ $contenidoIA }}
                </div>
            </div>
fo
        </div>
    </div>
</x-app-layout>