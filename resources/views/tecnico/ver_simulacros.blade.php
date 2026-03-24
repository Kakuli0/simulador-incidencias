<x-app-layout>
    <div class="py-12">
        <div class="max-w-5xl mx-auto px-4 sm:px-6">

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg overflow-hidden">

                <div class="p-6 text-gray-900 dark:text-gray-100">

                    @if ($conversacion_user)

                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm text-left border-collapse">

                                <!-- HEADER -->
                                <thead class="bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 uppercase text-xs">
                                    <tr>
                                        <th class="px-4 py-3">Modo</th>
                                        <th class="px-4 py-3">Dificultad</th>
                                        <th class="px-4 py-3">Nota</th>
                                        <th class="px-4 py-3">Observaciones</th>
                                    </tr>
                                </thead>

                                <!-- BODY -->
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">

                                    @foreach ($conversacion_user as $conversacion)
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition">

                                            <td class="px-4 py-3 font-semibold text-[#08B1A9]">
                                                <a href="{{ route('transcripcion.mostrar', $conversacion->id) }}"
                                                class="hover:underline">
                                                    {{ $conversacion->modo_nombre }}
                                                </a>
                                            </td>
                                            <td class="px-4 py-3">
                                                {{ $conversacion->modo_dificultad }}
                                            </td>

                                            <td class="px-4 py-3">
                                                {{ $conversacion->nota }}
                                            </td>

                                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                                {{ $conversacion->observacion }}
                                            </td>
                                        </tr>
                                    @endforeach

                                </tbody>

                            </table>
                        </div>

                    @else
                        <p class="text-center text-gray-500">
                            No hay conversaciones disponibles.
                        </p>
                    @endif

                </div>

            </div>

        </div>
    </div>
</x-app-layout>