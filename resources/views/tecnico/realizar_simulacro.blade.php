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
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-12 rounded-lg shadow-lg hover:shadow-xl transition-all transform hover:-translate-y-0.5">
                            {{ isset($nota) ? 'Volver a Enviar' : 'Finalizar Examen' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>