<x-app-layout>
    <main class="obj-main">

        {{-- Cabecera --}}
        <div class="obj-header">
            <div>
                <h1 class="obj-header__title">Gestión de Objetivos</h1>
                <p class="obj-header__subtitle">Define los objetivos mensuales que aparecerán en el dashboard</p>
            </div>
            <a href="{{ route('gestion.dashboard') }}" class="obj-btn obj-btn--back">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Volver al Dashboard
            </a>
        </div>

        {{-- Alertas de sesión --}}
        @if(session('success'))
            <div class="obj-alert obj-alert--success">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="obj-alert obj-alert--error">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                {{ session('error') }}
            </div>
        @endif

        <div class="obj-layout">

            {{-- Panel izquierdo: Formulario de creación --}}
            <div class="obj-panel">
                <h2 class="obj-panel__title">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Nuevo Objetivo
                </h2>
                <form action="{{ route('gestion.objetivos.store') }}" method="POST" class="obj-form">
                    @csrf
                    <div class="obj-form__group">
                        <label class="obj-form__label" for="nombre">Nombre del objetivo</label>
                        <input type="text" id="nombre" name="nombre" required
                               placeholder="Ej: Simulacros Este Mes"
                               class="obj-form__input">
                        <p class="obj-form__hint">Usa el mismo nombre exacto que el KPI del dashboard para mostrar la barra de progreso</p>
                    </div>
                    <div class="obj-form__row">
                        <div class="obj-form__group">
                            <label class="obj-form__label" for="objetivo">Objetivo</label>
                            <input type="number" id="objetivo" name="objetivo" required min="1"
                                   placeholder="100"
                                   class="obj-form__input">
                        </div>
                        <div class="obj-form__group">
                            <label class="obj-form__label" for="valor">Valor actual</label>
                            <input type="number" id="valor" name="valor" min="0" value="0"
                                   placeholder="0"
                                   class="obj-form__input">
                        </div>
                    </div>
                    <div class="obj-form__row">
                        <div class="obj-form__group">
                            <label class="obj-form__label" for="mes">Mes</label>
                            <select id="mes" name="mes" required class="obj-form__input">
                                <option value="">-- Mes --</option>
                                @foreach(['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'] as $i => $m)
                                    <option value="{{ $i + 1 }}" {{ $i + 1 == now()->month ? 'selected' : '' }}>{{ $m }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="obj-form__group">
                            <label class="obj-form__label" for="anio">Año</label>
                            <input type="number" id="anio" name="anio" required
                                   value="{{ now()->year }}" min="2020" max="2099"
                                   class="obj-form__input">
                        </div>
                    </div>

                    {{-- Nombre rápido KPI --}}
                    <div class="obj-form__group">
                        <label class="obj-form__label">Nombres de KPI disponibles</label>
                        <div class="obj-kpi-chips">
                            <button type="button" class="obj-kpi-chip" onclick="document.getElementById('nombre').value='Simulacros Este Mes'">Simulacros Este Mes</button>
                            <button type="button" class="obj-kpi-chip" onclick="document.getElementById('nombre').value='Nota Media Global'">Nota Media Global</button>
                            <button type="button" class="obj-kpi-chip" onclick="document.getElementById('nombre').value='Tasa de Aprobados'">Tasa de Aprobados</button>
                            <button type="button" class="obj-kpi-chip" onclick="document.getElementById('nombre').value='Técnicos Activos'">Técnicos Activos</button>
                            <button type="button" class="obj-kpi-chip" onclick="document.getElementById('nombre').value='Asignaciones Pendientes'">Asignaciones Pendientes</button>
                        </div>
                    </div>

                    <button type="submit" class="obj-btn obj-btn--primary">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Guardar Objetivo
                    </button>
                </form>
            </div>

            {{-- Panel derecho: Tabla de objetivos --}}
            <div class="obj-table-wrap">

                {{-- Filtros --}}
                <form method="GET" action="{{ route('gestion.objetivos') }}" class="obj-filters">
                    <select name="mes" class="obj-form__input obj-form__input--sm" onchange="this.form.submit()">
                        <option value="">Todos los meses</option>
                        @foreach(['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'] as $i => $m)
                            <option value="{{ $i + 1 }}" {{ request('mes') == $i + 1 ? 'selected' : '' }}>{{ $m }}</option>
                        @endforeach
                    </select>
                    @if($anios->count())
                    <select name="anio" class="obj-form__input obj-form__input--sm" onchange="this.form.submit()">
                        <option value="">Todos los años</option>
                        @foreach($anios as $a)
                            <option value="{{ $a }}" {{ request('anio') == $a ? 'selected' : '' }}>{{ $a }}</option>
                        @endforeach
                    </select>
                    @endif
                    @if(request('mes') || request('anio'))
                        <a href="{{ route('gestion.objetivos') }}" class="obj-btn obj-btn--clear">Limpiar</a>
                    @endif
                </form>

                @if($objetivos->isEmpty())
                    <div class="obj-empty">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                        <p>No hay objetivos configurados aún. Crea uno usando el formulario de la izquierda.</p>
                    </div>
                @else
                    <table class="obj-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Valor</th>
                                <th>Objetivo</th>
                                <th>Progreso</th>
                                <th>Mes / Año</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $meses = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
                            @endphp
                            @foreach($objetivos as $obj)
                            <tr>
                                <td><span class="obj-table__id">#{{ $obj->id }}</span></td>
                                <td><span class="obj-table__name">{{ $obj->nombre }}</span></td>
                                <td><span class="obj-table__num">{{ $obj->valor }}</span></td>
                                <td><span class="obj-table__num">{{ $obj->objetivo }}</span></td>
                                <td>
                                    <div class="obj-table__progress">
                                        <div class="obj-table__progress-bar">
                                            <div class="obj-table__progress-fill {{ $obj->porcentaje >= 100 ? 'obj-table__progress-fill--done' : '' }}"
                                                 style="width: {{ $obj->porcentaje }}%"></div>
                                        </div>
                                        <span class="obj-table__progress-pct">{{ $obj->porcentaje }}%</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="obj-table__badge">{{ $meses[$obj->mes] }} {{ $obj->anio }}</span>
                                </td>
                                <td>
                                    <div class="obj-table__actions">
                                        <button type="button"
                                                class="obj-action obj-action--edit"
                                                title="Editar"
                                                onclick="abrirModalEditar({{ json_encode($obj) }})">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </button>
                                        <form action="{{ route('gestion.objetivos.destroy', $obj->id) }}" method="POST" class="inline"
                                              onsubmit="return confirm('¿Eliminar este objetivo?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="obj-action obj-action--delete" title="Eliminar">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        {{-- Modal de edición --}}
        <div id="modal-editar" class="obj-modal-overlay" style="display:none">
            <div class="obj-modal">
                <div class="obj-modal__header">
                    <h3 class="obj-modal__title">Editar Objetivo</h3>
                    <button type="button" class="obj-modal__close" onclick="cerrarModal()">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <form id="form-editar" method="POST" class="obj-form">
                    @csrf
                    @method('PATCH')
                    <div class="obj-form__group">
                        <label class="obj-form__label">Nombre</label>
                        <input type="text" name="nombre" id="edit-nombre" required class="obj-form__input">
                    </div>
                    <div class="obj-form__row">
                        <div class="obj-form__group">
                            <label class="obj-form__label">Objetivo</label>
                            <input type="number" name="objetivo" id="edit-objetivo" required min="1" class="obj-form__input">
                        </div>
                        <div class="obj-form__group">
                            <label class="obj-form__label">Valor actual</label>
                            <input type="number" name="valor" id="edit-valor" min="0" class="obj-form__input">
                        </div>
                    </div>
                    <div class="obj-form__row">
                        <div class="obj-form__group">
                            <label class="obj-form__label">Mes</label>
                            <select name="mes" id="edit-mes" required class="obj-form__input">
                                @foreach(['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'] as $i => $m)
                                    <option value="{{ $i + 1 }}">{{ $m }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="obj-form__group">
                            <label class="obj-form__label">Año</label>
                            <input type="number" name="anio" id="edit-anio" required min="2020" max="2099" class="obj-form__input">
                        </div>
                    </div>
                    <div class="obj-modal__footer">
                        <button type="button" onclick="cerrarModal()" class="obj-btn obj-btn--cancel">Cancelar</button>
                        <button type="submit" class="obj-btn obj-btn--primary">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>

    </main>

    <link rel="stylesheet" href="{{ asset('css/objetivos.css') }}">
    <script src="{{ asset('js/objetivos.js') }}"></script>
</x-app-layout>
