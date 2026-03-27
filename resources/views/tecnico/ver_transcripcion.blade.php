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

                <h3 class="font-bold text-lg mb-4 text-gray-700 dark:text-gray-200">
                    {{ $conversacion->modo_tipo === 'texto' ? 'Resultados del Examen' : 'Transcripción de la Conversación' }}
                </h3>

                @if($conversacion->modo_tipo === 'texto' && isset($datos_examen['preguntas']))
                    <div class="space-y-6">
                        @foreach($datos_examen['preguntas'] as $index => $pregunta)
                            @php
                                $respuesta_usuario = $datos_examen['respuestas_usuario'][$index] ?? null;
                                $es_correcta = $respuesta_usuario === $pregunta['respuesta_correcta'];
                            @endphp
                            
                            <div class="border rounded-lg p-5 {{ $es_correcta ? 'bg-green-50 border-green-200 dark:bg-green-900/20' : 'bg-red-50 border-red-200 dark:bg-red-900/20' }}">
                                <p class="font-bold text-gray-800 dark:text-gray-100 mb-3">
                                    {{ $index + 1 }}. {{ $pregunta['pregunta'] }}
                                </p>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <span class="text-sm font-semibold uppercase text-gray-500">Tu respuesta:</span>
                                        <p class="font-medium {{ $es_correcta ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }}">
                                            @php
                                                $texto_respuesta_usuario = $pregunta['opciones'][$respuesta_usuario] ?? 'No contestada';
                                            @endphp
                                            {{ $respuesta_usuario }}) {{ $texto_respuesta_usuario }}
                                        </p>
                                    </div>
                                    
                                    @if(!$es_correcta)
                                        <div>
                                            <span class="text-sm font-semibold uppercase text-gray-500">Respuesta correcta:</span>
                                            <p class="font-medium text-green-700 dark:text-green-400">
                                                {{ $pregunta['respuesta_correcta'] }}) {{ $pregunta['opciones'][$pregunta['respuesta_correcta']] }}
                                            </p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="bg-gray-100 dark:bg-gray-700 p-4 rounded text-gray-800 dark:text-gray-200 whitespace-pre-wrap">
                        {{ $conversacion->transcripcion ?? 'Sin transcripción disponible' }}
                    </div>
                @endif

            </div>

        </div>
    </div>
</x-app-layout>