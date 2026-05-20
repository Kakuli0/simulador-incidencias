<x-app-layout>
    <div class="py-12 bg-[#d5f0ef] dark:bg-gray-900 min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            <!-- Boton Volver -->
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-[#08B1A9] dark:text-gray-400 dark:hover:text-[#08B1A9] transition-colors mb-6 group">
                <svg class="w-4 h-4 transform group-hover:-translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
                Volver al panel principal
            </a>

            <!-- Notificaciones Flash de Exito o Error -->
            @if(session('success'))
                <div id="flash-message" class="mb-6 p-4 bg-emerald-100 border border-emerald-400 text-emerald-800 rounded-lg text-center shadow-sm">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div id="flash-message" class="mb-6 p-4 bg-red-100 border border-red-400 text-red-800 rounded-lg text-center shadow-sm">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Filtro de Modos/Simulacros -->
            <div class="bg-white dark:bg-gray-800 p-5 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 flex items-center gap-4 mb-8">
                <form action="{{ route('gestion.configurar_simulacros') }}" method="GET" class="flex flex-wrap items-center gap-4 w-full">
                    <div class="flex-1 min-w-[200px]">
                        <label for="dificultad" class="block text-xs font-bold text-gray-500 uppercase mb-1">Filtrar por dificultad</label>
                        <select name="dificultad" id="dificultad" class="w-full border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-[#08B1A9] transition-all">
                            <option value="">Todas las dificultades</option>
                            <option value="facil" {{ request('dificultad') == 'facil' ? 'selected' : '' }}>Fácil</option>
                            <option value="medio" {{ request('dificultad') == 'medio' ? 'selected' : '' }}>Medio</option>
                            <option value="dificil" {{ request('dificultad') == 'dificil' ? 'selected' : '' }}>Difícil</option>
                        </select>
                    </div>
                    <div class="flex gap-2 self-end">
                        <button type="submit" class="bg-[#08B1A9] text-white px-8 py-2.5 rounded-xl font-bold hover:bg-[#068a84] transition-all shadow-md">
                            Filtrar
                        </button>
                        <a href="{{ route('gestion.configurar_simulacros') }}" class="bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 px-8 py-2.5 rounded-xl font-bold hover:bg-gray-200 dark:hover:bg-gray-600 transition-all">
                            Limpiar
                        </a>
                    </div>
                </form>
            </div>

            <!-- LISTADO DE MODOS DISPONIBLES -->
            <h2 class="text-xl font-bold text-gray-800 dark:text-gray-200 mb-6 flex items-center gap-2">
                <svg class="w-6 h-6 text-[#08B1A9]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 012-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v4M7 7h10"></path></svg>
                Modos de Simulacro Activos
            </h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 mb-12">
                <!-- Por cada modo de simulacro, se muestra una tarjeta -->
                @forelse($modos as $modo)
                    <div onclick="openModoModal({{ $modo->id }})" class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden flex flex-col transition-all hover:shadow-xl hover:-translate-y-1 group cursor-pointer">

                        <!-- Cabecera de la Tarjeta (Modo) -->
                        <div class="p-6 bg-[#181818] text-white relative h-[110px]">
                            <div class="flex justify-between items-start">
                                <div class="min-w-0 flex-1 pr-4">
                                    <div class="flex gap-2">
                                        <span class="text-xs font-bold uppercase tracking-widest px-2 py-1 rounded bg-white/10 text-[#08B1A9]">
                                            {{ $modo->dificultad }}
                                        </span>
                                        <span class="text-xs font-bold uppercase tracking-widest px-2 py-1 rounded bg-white/20 text-white/80">
                                            {{ $modo->tipo }}
                                        </span>
                                    </div>
                                    <h3 class="text-2xl font-bold mt-2 text-white group-hover:text-[#08B1A9] transition-colors truncate" title="{{ $modo->nombre }}">{{ $modo->nombre }}</h3>
                                </div>
                                <div class="flex gap-2 flex-shrink-0">

                                    <!-- Boton Eliminar -->
                                    <form action="{{ route('gestion.modos.destroy', $modo->id) }}" method="POST" onsubmit="return confirm('¿Estás seguro de que quieres eliminar este modo de simulacro?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-gray-400 hover:text-red-500 transition-colors" title="Eliminar modo">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Cuerpo de la Tarjeta -->
                        <div class="p-6 flex-1 flex flex-col justify-between">
                            <div class="mb-4 relative h-[60px]">
                                <h4 class="text-xs font-bold text-gray-400 uppercase mb-2">Descripcion</h4>
                                <p class="text-gray-600 dark:text-gray-300 text-sm leading-relaxed italic line-clamp-2">
                                    "{{ $modo->descripcion }}"
                                </p>
                            </div>

                            <div class="pt-4 border-t border-gray-50 dark:border-gray-700 mt-auto relative h-[50px]">
                                <h4 class="text-xs font-bold text-gray-400 uppercase mb-2">Prompt configurado:</h4>
                                <p class="text-xs text-gray-500 truncate">
                                    @if($modo->tipo === 'texto')
                                        @php
                                            $json = preg_replace('/^```json|```$/m', '', $modo->prompt);
                                            $data = json_decode($json, true);
                                        @endphp
                                        {{ $data['preguntas'][0]['pregunta'] ?? 'Sin preguntas configuradas' }}
                                    @else
                                        {{ $modo->prompt }}
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full bg-white dark:bg-gray-800 rounded-2xl p-12 text-center border-2 border-dashed border-gray-200 dark:border-gray-700">
                        <p class="text-gray-400 text-lg italic">No hay modos de simulacro configurados todavía.</p>
                    </div>
                @endforelse
            </div>

            <!-- Paginacion de los modos de simulacro -->
            <div class="flex justify-center mt-8">
                {{ $modos->links() }}
            </div>

            <hr class="my-12 border-0 h-px bg-gray-400 dark:bg-gray-500">

            <!-- FORMULARIO PARA CREAR NUEVO MODO -->
            @if(Auth::user()->rol === 'admin' || Auth::user()->rol === 'jefe_tecnico')
                <div class="bg-white dark:bg-gray-800 p-8 rounded-3xl shadow-xl border border-[#08B1A9]/20 mt-12 mb-12">
                    <h2 class="text-2xl font-bold mb-8 text-gray-800 dark:text-white flex items-center gap-3">
                        <div class="p-2 bg-[#08B1A9]/10 rounded-xl">
                            <svg class="w-6 h-6 text-[#08B1A9]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                        </div>
                        Crear Nuevo Modo de Simulacro
                    </h2>
                    
                    <!-- Formulario para crear un nuevo modo de simulacro -->
                    <form id="configModoForm" action="{{ route('gestion.modos.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        @csrf
                        <!-- Columna Izquierda: Datos del Modo -->
                        <div class="space-y-6">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                                    Nombre del Modo <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="nombre" id="nombre_input" required placeholder="Ej: Avería Fibra Masiva"
                                    class="w-full border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-xl px-5 py-3.5 focus:ring-2 focus:ring-[#08B1A9] outline-none transition-all shadow-sm">
                            </div>

                            <div class="grid grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                                        Nivel de Dificultad <span class="text-red-500">*</span>
                                    </label>
                                    <div class="grid grid-cols-3 gap-2">
                                        <label class="cursor-pointer">
                                            <input type="radio" name="dificultad" value="facil" class="peer hidden" checked>
                                            <div class="text-center py-2 rounded-lg border-2 border-gray-100 dark:border-gray-700 peer-checked:border-[#08B1A9] peer-checked:bg-[#08B1A9]/5 peer-checked:text-[#08B1A9] transition-all text-xs font-bold text-gray-500">
                                                Fácil
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="dificultad" value="medio" class="peer hidden">
                                            <div class="text-center py-2 rounded-lg border-2 border-gray-100 dark:border-gray-700 peer-checked:border-yellow-400 peer-checked:bg-yellow-50 peer-checked:text-yellow-600 transition-all text-xs font-bold text-gray-500">
                                                Medio
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="dificultad" value="dificil" class="peer hidden">
                                            <div class="text-center py-2 rounded-lg border-2 border-gray-100 dark:border-gray-700 peer-checked:border-red-500 peer-checked:bg-red-50 peer-checked:text-red-600 transition-all text-xs font-bold text-gray-500">
                                                Difícil
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                                        Tipo de Simulacro <span class="text-red-500">*</span>
                                    </label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <label class="cursor-pointer">
                                            <input type="radio" name="tipo" value="voz" class="peer hidden" checked onchange="toggleFormType('voz')">
                                            <div class="text-center py-2 rounded-lg border-2 border-gray-100 dark:border-gray-700 peer-checked:border-[#08B1A9] peer-checked:bg-[#08B1A9]/5 peer-checked:text-[#08B1A9] transition-all text-xs font-bold text-gray-500">
                                                Voz
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="tipo" value="texto" class="peer hidden" onchange="toggleFormType('texto')">
                                            <div class="text-center py-2 rounded-lg border-2 border-gray-100 dark:border-gray-700 peer-checked:border-[#08B1A9] peer-checked:bg-[#08B1A9]/5 peer-checked:text-[#08B1A9] transition-all text-xs font-bold text-gray-500">
                                                Texto
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="grid gap-6 {{ old('tipo', 'voz') === 'texto' ? 'hidden' : '' }}" id="tematica_section">
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                                        Temática del simulacro <span class="text-red-500">*</span>
                                    </label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <label class="cursor-pointer">
                                            <input type="radio" name="tematica" value="bajas" class="peer hidden" checked>
                                            <div class="text-center py-2 rounded-lg border-2 border-gray-100 dark:border-gray-700 peer-checked:border-[#08B1A9] peer-checked:bg-[#08B1A9]/5 peer-checked:text-[#08B1A9] transition-all text-xs font-bold text-gray-500">
                                                Bajas
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="tematica" value="ventas" class="peer hidden">
                                            <div class="text-center py-2 rounded-lg border-2 border-gray-100 dark:border-gray-700 peer-checked:border-[#08B1A9] peer-checked:bg-[#08B1A9]/5 peer-checked:text-[#08B1A9] transition-all text-xs font-bold text-gray-500">
                                                Ventas
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                                    Descripcion General <span class="text-red-500">*</span>
                                </label>
                                <textarea name="descripcion" id="descripcion_input" required rows="8" placeholder="Breve resumen de lo que el tecnico se encontrará en este simulacro..."
                                        class="w-full border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-xl px-5 py-3.5 focus:ring-2 focus:ring-[#08B1A9] outline-none transition-all shadow-sm"></textarea>
                            </div>
                        </div>

                        <!-- Columna Derecha: El Prompt (El cerebro del simulacro) o PDF -->
                        <div class="space-y-6 flex flex-col h-full">
                            <div id="prompt_section" class="flex-1 flex flex-col relative">
                                <label class="text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 flex items-center justify-between">
                                    <span>Prompt <span class="text-red-500">*</span></span>
                                </label>
                                <textarea name="prompt" id="prompt_textarea" placeholder="Actúa como un cliente muy enfadado..."
                                    class="w-full flex-1 border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-xl px-5 py-3.5 focus:ring-2 focus:ring-[#08B1A9] outline-none transition-all shadow-sm font-mono text-sm leading-relaxed min-h-[250px]">{{ $prompt ?? '' }}</textarea>
                            </div>

                            <!-- PDF y Texto Manual en un mismo contenedor flex para que vayan juntos -->
                            <div id="texto_options_container" class="hidden flex-col gap-6 flex-1">
                                <!-- Selector de Origen de Contenido -->
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                                        Fuente de Contenido <span class="text-red-500">*</span>
                                    </label>
                                    <div class="grid grid-cols-3 gap-2">
                                        <label class="cursor-pointer">
                                            <input type="radio" name="fuente_contenido" value="sistema" class="peer hidden" checked onchange="toggleContentSource('sistema')">
                                            <div class="text-center py-2 rounded-lg border-2 border-gray-100 dark:border-gray-700 peer-checked:border-[#08B1A9] peer-checked:bg-[#08B1A9]/5 peer-checked:text-[#08B1A9] transition-all text-[10px] font-bold text-gray-500">
                                                PDF Sistema
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="fuente_contenido" value="propio" class="peer hidden" onchange="toggleContentSource('propio')">
                                            <div class="text-center py-2 rounded-lg border-2 border-gray-100 dark:border-gray-700 peer-checked:border-[#08B1A9] peer-checked:bg-[#08B1A9]/5 peer-checked:text-[#08B1A9] transition-all text-[10px] font-bold text-gray-500">
                                                Subir PDF
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="fuente_contenido" value="manual" class="peer hidden" onchange="toggleContentSource('manual')">
                                            <div class="text-center py-2 rounded-lg border-2 border-gray-100 dark:border-gray-700 peer-checked:border-[#08B1A9] peer-checked:bg-[#08B1A9]/5 peer-checked:text-[#08B1A9] transition-all text-[10px] font-bold text-gray-500">
                                                Escribir
                                            </div>
                                        </label>
                                    </div>
                                </div>

                                <!-- Sección: PDF de la Base de Datos -->
                                <div id="pdf_database_section" class="flex-1 flex flex-col">
                                    <label class="text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Seleccionar PDF del Sistema</label>
                                    <select name="pdf_db_id" id="pdf_db_id" class="w-full border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-xl px-5 py-3.5 focus:ring-2 focus:ring-[#08B1A9] outline-none transition-all shadow-sm">
                                        <option value="">Selecciona un PDF...</option>
                                        @foreach($pdfs as $pdf)
                                            <option value="{{ $pdf->id }}">{{ $pdf->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Sección: Subir PDF Propio -->
                                <div id="pdf_propio_section" class="hidden flex-1 flex flex-col">
                                    <label class="text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Subir PDF del Simulacro</label>
                                    <div class="flex-1 flex flex-col items-center justify-center border-2 border-dashed border-gray-200 dark:border-gray-700 rounded-2xl p-8 bg-gray-50 dark:bg-gray-900/50">
                                        <svg class="w-12 h-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                        <p class="text-xs text-gray-500 mb-2 text-center">Selecciona un archivo PDF.</p>
                                        <input type="file" name="pdf_file" id="pdf_file_input" accept=".pdf" class="block w-full text-[10px] text-gray-500 file:mr-2 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-[#08B1A9]/10 file:text-[#08B1A9] hover:file:bg-[#08B1A9]/20 transition-all">
                                    </div>
                                </div>

                                <!-- Sección: Texto Manual -->
                                <div id="text_section" class="hidden flex-1 flex flex-col">
                                    <label class="text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Contenido Manual para el Examen</label>
                                    <textarea name="extra_text" id="text_input" rows="8" placeholder="Introduce de que quieres el examen..."
                                            class="w-full flex-1 border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-xl px-5 py-3.5 focus:ring-2 focus:ring-[#08B1A9] outline-none transition-all shadow-sm font-mono text-sm leading-relaxed min-h-[200px]"></textarea>
                                </div>
                            </div>

                            <!-- Datos extras -->
                            <div class="" id="datos_extras">
                                <label class="text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Datos Extras (Opcional)</label>
                                <textarea name="datos_extras" id="datos_extras_input" rows="2" placeholder="Introduce datos extras..."
                                        class="w-full flex-1 border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-xl px-5 py-3.5 focus:ring-2 focus:ring-[#08B1A9] outline-none transition-all shadow-sm font-mono text-sm leading-relaxed"></textarea>
                            </div>

                            <div class="flex flex-col md:flex-row gap-4" id="info_text">
                                <p class="italic text-gray-500 dark:text-gray-400 text-center text-sm">Por prioridad se tomará primero el PDF del sistema, luego el PDF subido por el usuario y por último el contenido manual.</p>
                            </div>
                            
                            <div class="pt-4">
                                <!-- Botón para generar el prompt -->
                                <button type="button" id="generate_prompt_btn" onclick="generatePrompt()"
                                        class="w-full bg-[#181818] text-white font-bold py-5 rounded-2xl hover:bg-[#08B1A9] disabled:bg-gray-400 disabled:cursor-not-allowed transform hover:scale-[1.02] transition-all shadow-xl flex items-center justify-center gap-3 mb-4">
                                    <svg id="sparkle_icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456ZM16.894 20.567 16.5 21.75l-.394-1.183a2.25 2.25 0 0 0-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 0 0 1.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 0 0 1.423 1.423l1.183.394-1.183.394a2.25 2.25 0 0 0-1.423 1.423Z" />
                                    </svg>
                                    <span id="btn_text">Generar Prompt</span>
                                </button>

                                <!-- Botón para guardar el modo de simulacro -->
                                <button type="submit"
                                        class="w-full bg-[#181818] text-white font-bold py-5 rounded-2xl hover:bg-[#08B1A9] transform hover:scale-[1.02] transition-all shadow-xl flex items-center justify-center gap-3">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    Guardar Nuevo Modo de Simulacro
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Script js -->
                    <script src="{{ asset('js/configurar_simulacros.js') }}"></script>
                </div>
            @endif
        </div>
    </div>

    <!-- Modal de Detalles del Modo -->
    <div id="modoModal" class="hidden fixed inset-0 z-[60] overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Boton cerrar -->
            <div class="fixed inset-0 bg-gray-500/75 dark:bg-gray-900/80 backdrop-blur-sm transition-opacity" aria-hidden="true" onclick="closeModoModal()"></div>

            <!-- Contenido del Modal -->
            <div class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-[2.5rem] text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-5xl sm:w-full border border-white/20">
                <div class="relative">
                    <!-- Boton cerrar -->
                    <button onclick="closeModoModal()" class="absolute top-8 right-8 text-gray-400 hover:text-[#08B1A9] transition-all hover:rotate-90 duration-300 z-10">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>

                    <div class="p-10">
                        <div class="flex flex-wrap items-center gap-4 mb-8">
                            <div id="modal-dificultad-badge" class="px-4 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-[0.2em]">
                                <!-- Dificultad -->
                            </div>
                            <div id="modal-tipo-badge" class="px-4 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-[0.2em] bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">
                                <!-- Tipo -->
                            </div>
                        </div>

                        <h3 class="text-4xl font-black text-gray-900 dark:text-white mb-10 tracking-tight" id="modal-titulo"></h3>
                        
                        <div class="grid grid-cols-1 lg:grid-cols-5 gap-10">
                            <div class="lg:col-span-2">
                                <div class="flex items-center gap-2 mb-4">
                                    <div class="w-1.5 h-1.5 rounded-full bg-[#08B1A9]"></div>
                                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-widest">Contexto del Simulacro</h4>
                                </div>
                                <div class="bg-gray-50 dark:bg-gray-900/50 rounded-3xl p-8 border border-gray-100 dark:border-gray-700 min-h-[200px]">
                                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed italic text-lg" id="modal-descripcion"></p>
                                </div>
                            </div>
                            <div class="lg:col-span-3">
                                <div class="flex items-center gap-2 mb-4">
                                    <div class="w-1.5 h-1.5 rounded-full bg-[#08B1A9]"></div>
                                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-widest">Prompt / Contenido Configurado</h4>
                                </div>
                                <div class="bg-[#181818] rounded-3xl p-8 shadow-inner group">
                                    <div class="max-h-[450px] overflow-y-auto pr-4 custom-scrollbar">
                                        <div class="text-xs text-emerald-400/80 font-mono whitespace-pre-wrap leading-loose" id="modal-prompt"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Carga -->
    <div id="loadingModal" class="hidden fixed inset-0 z-[100] items-center justify-center bg-gray-900/60 backdrop-blur-sm transition-opacity">
        <div class="bg-white dark:bg-gray-800 rounded-3xl p-10 flex flex-col items-center gap-6 shadow-2xl border border-white/20">
            <div class="relative">
                <div class="w-16 h-16 border-4 border-[#08B1A9]/20 border-t-[#08B1A9] rounded-full animate-spin"></div>
                <div class="absolute inset-0 flex items-center justify-center">
                    <svg class="w-6 h-6 text-[#08B1A9] animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                </div>
            </div>
            <div class="text-center">
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">Generando Prompt</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">Se está diseñando tu simulacro, por favor espera...</p>
            </div>
        </div>
    </div>

    <!-- Estilos para el scrollbar del modal -->
    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #333; border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #08B1A9; }
    </style>
</x-app-layout>