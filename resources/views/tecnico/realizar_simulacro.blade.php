<x-app-layout>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 text-gray-900 dark:text-gray-100 uppercase font-black text-center text-3xl">
                    Simulacro: {{ $modo->nombre ?? 'Desconocido' }}
                </div>
            </div>

            @if(isset($nota))
                <div class="bg-blue-100 dark:bg-blue-900 border-l-4 border-blue-500 p-4 mb-6 rounded shadow-md">
                    <h2 class="text-xl font-bold mb-2">Resultado</h2>
                    <p class="text-lg">Correctas: <span class="font-bold">{{ $correctas }} / {{ $total }}</span></p>
                    <p class="text-lg">Nota: <span class="font-bold text-2xl">{{ number_format($nota, 1) }}</span></p>
                    <p class="text-lg italic">Observaciones: {{ $observaciones }}</p>
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                @if($modo->tipo === 'voz')
                    <!-- SIMULACIÓN POR VOZ -->
                    <!-- ID del modo para que el script de JS sepa con qué configuración interactuar -->
                    <input type="hidden" id="modo-id" value="{{ $modo->id }}">
                    <div class="text-center mb-8">
                        <div class="inline-flex rounded-full bg-[#08B1A9]/10 p-4 mb-4">
                            <svg class="w-12 h-12 text-[#08B1A9]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"></path>
                            </svg>
                        </div>
                        <h3 class="text-2xl font-bold mb-2">Simulador de Conversación por Voz</h3>
                        <p class="text-gray-500 max-w-lg mx-auto italic">
                            Pulsa el botón, habla con naturalidad y verás lo que dices en tiempo real.
                        </p>
                    </div>

                    <!-- Visualización de transcripción en vivo -->
                    <div class="mb-6">
                        <div class="bg-gray-50 dark:bg-gray-900/50 rounded-2xl p-6 border-2 border-dashed border-[#08B1A9]/30 relative">
                            <div id="status-indicator" class="absolute top-4 right-4 flex items-center gap-2 text-xs font-bold text-gray-400">
                                <span class="w-2 h-2 rounded-full bg-gray-400 animate-pulse"></span>
                                ESPERANDO...
                            </div>
                            <p id="live-transcript" class="text-xl font-medium text-gray-800 dark:text-gray-200 leading-relaxed italic">
                                Tu intervención aparecerá aquí mientras hablas...
                            </p>
                        </div>
                    </div>

                    <!-- Historial de Conversación (Simulado para ahora) -->
                    <div id="chat-history" class="space-y-4 mb-10 max-h-[400px] overflow-y-auto custom-scrollbar p-2">
                        <!-- Las burbujas de chat aparecerán aquí -->
                    </div>

                    <!-- Botones de Control -->
                    <div class="flex flex-col items-center gap-6">
                        <button id="record-btn" class="relative group">
                            <div class="absolute -inset-4 bg-[#08B1A9]/20 rounded-full blur opacity-0 group-hover:opacity-100 transition-opacity"></div>
                            <div id="record-circle" class="relative bg-[#08B1A9] text-white w-20 h-20 rounded-full flex items-center justify-center shadow-xl transform transition-all active:scale-95 group-hover:scale-105">
                                <svg id="mic-icon" class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"></path>
                                </svg>
                                <div id="recording-pulse" class="hidden absolute -inset-2 border-4 border-red-500 rounded-full animate-ping opacity-50"></div>
                            </div>
                        </button>
                        <p id="record-text" class="text-sm font-bold text-[#08B1A9] uppercase tracking-wider">Pulsar para hablar</p>
                    </div>

                    <div class="mt-8 mb-6 max-w-3xl mx-auto w-full">
                        <div class="bg-gray-50 dark:bg-gray-900/50 rounded-2xl p-5 border border-gray-200 dark:border-gray-700">
                            <label for="text-input" class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-2">Escribe tu mensaje</label>
                            <div class="flex gap-3 items-center">
                                <input id="text-input" type="text" placeholder="Escribe aquí y pulsa Enviar" class="flex-1 rounded-full border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[#08B1A9]" />
                                <button id="send-text-btn" type="button" class="bg-[#08B1A9] hover:bg-[#06817b] text-white font-bold px-6 py-3 rounded-full shadow-lg transition-all">Enviar</button>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Puedes escribir tu intervención en lugar de hablar. También se añade al historial de la conversación.</p>
                        </div>
                    </div>

                    <div class="mt-12 flex justify-center border-t border-gray-100 dark:border-gray-700 pt-8 w-full">
                                <form id="finalizar-voz-form" action="{{ route('tecnico.finalizar_voz') }}" method="POST">
                            @csrf
                            <!-- Se envía el ID del modo y el historial completo de la charla para la evaluación final -->
                            <input type="hidden" name="modo_id" value="{{ $modo->id }}">
                            <input type="hidden" name="history" id="final-history">
                            <button type="submit" class="bg-[#08B1A9] hover:bg-[#06817b] text-white font-bold py-3 px-12 rounded-lg shadow-lg hover:shadow-xl transition-all transform hover:-translate-y-0.5 flex items-center gap-3">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                                Finalizar Simulacro
                            </button>
                        </form>
                    </div>

                    <script>
                        //Antes de enviar el formulario final, recopilamos todas las burbujas de chat actuales
                        document.getElementById('finalizar-voz-form').addEventListener('submit', function() {
                            const chatHistory = document.getElementById('chat-history');
                            const history = [];
                            chatHistory.querySelectorAll('.flex').forEach(msg => {
                                //Determinamos el rol según la clase de alineación (derecha=user, izquierda=assistant)
                                const role = msg.classList.contains('justify-end') ? 'user' : 'assistant';
                                const contentEl = msg.querySelector('.message-content');
                                const text = contentEl ? (contentEl.getAttribute('data-original-text') || contentEl.innerText) : msg.innerText.replace(/^(Tú|Cliente)\n/, '');
                                history.push({ role, text });
                            });
                            //Guardamos el JSON resultante en el campo oculto
                            document.getElementById('final-history').value = JSON.stringify(history);
                        });
                    </script>

                    <!-- Script de Voz en Vivo -->
                    <script src="{{ asset('js/live_speech.js') }}"></script>

                @else
                    <!-- SIMULACIÓN POR TEXTO (EXAMEN) -->
                    <form method="POST" action="{{ route('tecnico.corregir_simulacro') }}">
                        @csrf
                        
                        @if($examen && isset($examen['preguntas']))
                            @foreach($examen['preguntas'] as $index => $pregunta)
                                <div class="mb-8 border-b border-gray-200 dark:border-gray-700 pb-4 last:border-0">
                                    <p class="text-lg font-bold mb-3 flex items-start">
                                        <span class="bg-gray-100 dark:bg-gray-700 px-3 py-1 rounded mr-3">{{ $index + 1 }}</span>
                                        {{ $pregunta['pregunta'] }}
                                    </p>

                                    <div class="space-y-2 ml-10">
                                        @foreach($pregunta['opciones'] as $key => $opcion)
                                            <label class="flex items-center space-x-3 p-3 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 cursor-pointer transition-colors border border-transparent hover:border-gray-200 dark:hover:border-gray-600">
                                                <input type="radio" 
                                                       name="respuestas[{{ $index }}]" 
                                                       value="{{ $key }}" 
                                                       class="form-radio h-5 w-5 text-indigo-600 focus:ring-indigo-500"
                                                       {{ (isset($respuestas[$index]) && $respuestas[$index] == $key) ? 'checked' : '' }}
                                                       {{ isset($nota) ? 'disabled' : '' }}
                                                       required>
                                                <span class="text-gray-700 dark:text-gray-300 font-semibold w-6">{{ $key }})</span>
                                                <span class="text-gray-900 dark:text-gray-100">{{ $opcion }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4" role="alert">
                                <p class="font-bold">Error</p>
                                <p>No se han podido cargar las preguntas. El prompt no tiene un formato válido.</p>
                            </div>
                        @endif

                        <!-- Guardamos examen completo y modo_id -->
                        <input type="hidden" name="examen" value="{{ json_encode($examen) }}">
                        <input type="hidden" name="modo_id" value="{{ $modo->id }}">

                        <div class="mt-10 flex justify-center">
                            @if(isset($nota))
                                <a href="{{ route('tecnico.inicio') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-12 rounded-lg shadow-lg hover:shadow-xl transition-all transform hover:-translate-y-0.5 text-center">
                                    Volver al Inicio
                                </a>
                            @else
                                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-12 rounded-lg shadow-lg hover:shadow-xl transition-all transform hover:-translate-y-0.5">
                                    Finalizar Examen
                                </button>
                            @endif
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
    <!-- Estilos adicionales para la simulación de voz -->
    <style>
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in-up {
            animation: fadeInUp 0.3s ease-out forwards;
        }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        .dark .custom-scrollbar::-webkit-scrollbar-thumb { background: #4a5568; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #08B1A9; }
    </style>
</x-app-layout>