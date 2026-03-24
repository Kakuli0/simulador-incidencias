<x-app-layout>
    <div class="py-12">
        <div class="max-w-4xl mx-auto px-4 sm:px-6">

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">

                <h2 class="text-xl font-bold text-[#08B1A9] mb-4">
                    {{ $conversacion->modo_nombre }}
                </h2>

                <p class="mb-2">
                    <strong>Dificultad:</strong> {{ $conversacion->modo_dificultad }}
                </p>

                <p class="mb-2">
                    <strong>Nota:</strong> {{ $conversacion->nota }}
                </p>

                <p class="mb-4">
                    <strong>Observaciones:</strong> {{ $conversacion->observacion }}
                </p>

                <hr class="my-4 border-gray-300 dark:border-gray-600">

                <h3 class="font-semibold mb-2">Transcripción</h3>

                <div class="bg-gray-100 dark:bg-gray-700 p-4 rounded">
                    {{ $conversacion->transcripcion ?? 'Sin transcripción disponible' }}
                </div>

            </div>

        </div>
    </div>
</x-app-layout>