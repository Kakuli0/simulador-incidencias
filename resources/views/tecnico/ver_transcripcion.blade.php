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
                            
                            <div class="border rounded-2xl p-6 {{ $es_correcta ? 'bg-green-50/50 border-green-100 dark:bg-green-900/10 dark:border-green-800' : 'bg-red-50/50 border-red-100 dark:bg-red-900/10 dark:border-red-800' }}">
                                <p class="font-bold text-gray-800 dark:text-gray-100 mb-4 flex gap-3">
                                    <span class="flex-shrink-0 w-6 h-6 rounded-full bg-white dark:bg-gray-800 flex items-center justify-center text-xs shadow-sm">{{ $index + 1 }}</span>
                                    {{ $pregunta['pregunta'] }}
                                </p>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 ml-9">
                                    <div class="relative p-3 rounded-xl {{ $es_correcta ? 'bg-green-100/50 dark:bg-green-800/20' : 'bg-red-100/50 dark:bg-red-800/20' }}">
                                        <span class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Tu Respuesta</span>
                                        <p class="text-sm font-bold {{ $es_correcta ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }}">
                                            @php
                                                $texto_respuesta_usuario = $pregunta['opciones'][$respuesta_usuario] ?? 'No contestada';
                                            @endphp
                                            {{ $respuesta_usuario }}) {{ $texto_respuesta_usuario }}
                                        </p>
                                    </div>
                                    
                                    @if(!$es_correcta)
                                        <div class="p-3 rounded-xl bg-green-100/50 dark:bg-green-800/20">
                                            <span class="block text-[10px] font-bold uppercase text-gray-500 mb-1">Respuesta Correcta</span>
                                            <p class="text-sm font-bold text-green-700 dark:text-green-400">
                                                {{ $pregunta['respuesta_correcta'] }}) {{ $pregunta['opciones'][$pregunta['respuesta_correcta']] }}
                                            </p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @elseif($conversacion->modo_tipo === 'voz' && isset($historial_voz))
                    <div class="space-y-4 max-h-[600px] overflow-y-auto custom-scrollbar p-6 bg-gray-50 dark:bg-gray-900/50 rounded-2xl border border-gray-100 dark:border-gray-800">
                        @foreach($historial_voz as $mensaje)
                            <div class="flex {{ $mensaje['role'] === 'user' ? 'justify-end' : 'justify-start' }} animate-fade-in-up">
                                <div class="max-w-[80%] rounded-[1.5rem] px-5 py-3 shadow-md relative {{ $mensaje['role'] === 'user' ? 'bg-[#08B1A9] text-white rounded-tr-none' : 'bg-white dark:bg-gray-700 text-gray-800 dark:text-gray-100 rounded-tl-none border border-gray-100 dark:border-gray-600' }}">
                                    <div class="flex items-center justify-between gap-4">
                                        <div class="text-[10px] uppercase font-bold opacity-60 mb-1">
                                            {{ $mensaje['role'] === 'user' ? 'Tú' : 'Cliente' }}
                                        </div>
                                    </div>
                                    <div class="message-content leading-relaxed">{!! preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', e($mensaje['text'])) !!}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="bg-gray-50 dark:bg-gray-900/80 p-6 rounded-2xl text-gray-700 dark:text-gray-300 whitespace-pre-wrap leading-relaxed border border-gray-100 dark:border-gray-800">
                        {{ $conversacion->transcripcion ?? 'Sin transcripción disponible' }}
                    </div>
                @endif

                <div class="mt-8 flex justify-center">
                    <a href="{{ route('tecnico.ver_simulacros') }}" class="bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-600 dark:text-gray-300 font-bold py-3 px-8 rounded-xl transition-colors">
                        Volver al listado
                    </a>
                </div>

            </div>

        </div>
    </div>
    <style>
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in-up { animation: fadeInUp 0.3s ease-out forwards; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        .dark .custom-scrollbar::-webkit-scrollbar-thumb { background: #4a5568; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #08B1A9; }
    </style>
</x-app-layout>