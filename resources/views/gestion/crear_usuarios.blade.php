<x-app-layout>
    <div class="py-12 bg-[#d5f0ef] dark:bg-gray-900 min-h-screen">
        <!-- Mensaje de éxito -->
        @if (session('success'))
            <p
                x-data="{ show: true }"
                x-show="show"
                x-transition 
                x-init="setTimeout(() => show = false, 5000)"
                class="text-lg font-bold text-green-600 dark:text-green-400 bg-green-300 flex justify-center mb-4"
            >{{ session('success') }}</p>
        @endif

        <div class="max-w-8xl mx-auto px-4 sm:px-6 lg:px-8 xl:px-10 flex flex-col lg:grid lg:grid-cols-12 items-start gap-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm rounded-[32px] w-full lg:col-span-4">
                <div class="p-8 text-gray-900 dark:text-gray-100">
                    <header class="mb-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100" id="form-title">
                            {{ __('Añadir Nuevo Usuario') }}
                        </h3>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400" id="form-description">
                            {{ __('Completa la información para registrar un nuevo usuario en el sistema.') }}
                        </p>
                    </header>

                    <form id="user-form" action="{{ route('gestion.store_usuarios') }}" method="POST" class="mt-6 space-y-6 max-w-xl">
                        @csrf
                        <div id="method-field"></div>

                        <!-- Nombre -->
                        <div>
                            <x-input-label for="name" :value="__('Nombre Completo')" />
                            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required autofocus autocomplete="name" />
                            <x-input-error class="mt-2" :messages="$errors->get('name')" />
                        </div>

                        <!-- Email -->
                        <div>
                            <x-input-label for="email" :value="__('Correo Electrónico')" />
                            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" required autocomplete="username" />
                            <x-input-error class="mt-2" :messages="$errors->get('email')" />
                        </div>

                        <!-- Contraseña -->
                        <div>
                            <x-input-label for="password" :value="__('Contraseña')" />
                            <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
                            <p class="text-xs text-gray-500 mt-1 hidden" id="password-hint">Deja en blanco para no cambiar</p>
                            <x-input-error class="mt-2" :messages="$errors->get('password')" />
                        </div>

                         <!-- Confirmar Contraseña -->
                         <div>
                            <x-input-label for="password_confirmation" :value="__('Confirmar Contraseña')" />
                            <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
                            <x-input-error class="mt-2" :messages="$errors->get('password_confirmation')" />
                        </div>

                        <!-- Rol -->
                        <div>
                            <x-input-label for="rol" :value="__('Rol')" />
                            <select id="rol" name="rol" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                                <option value="">Selecciona un rol</option>
                                <option value="admin">Administrador</option>
                                <option value="jefe_tecnico">Jefe Técnico</option>
                                <option value="tecnico">Técnico</option>
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('rol')" />
                        </div>

                        <div class="flex items-center gap-4">
                            <x-primary-button id="submit-button">{{ __('Crear Usuario') }}</x-primary-button>
                            <button type="button" id="cancel-button" class="hidden text-sm text-gray-600 dark:text-gray-400 hover:underline">Cancelar edición</button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="w-full lg:col-span-8">
                <!-- Tabla de Resultados -->
                <div class="bg-white dark:bg-gray-800 rounded-[32px] overflow-hidden border border-[#CBD5E1] dark:border-gray-700 shadow-sm">
                    <div class="overflow-x-auto p-6">
                        <header>
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                                {{ __('Usuarios Registrados') }}
                            </h3>
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                {{ __('A continuación se muestran los usuarios registrados en el sistema.') }}
                            </p>
                        </header>
                        <div class="mt-6 mb-6 grid gap-4 xl:grid-cols-3">
                            <div>
                                <label for="tablaUsuariosFilter" class="block text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] mb-2">Buscar usuarios</label>
                                <input id="tablaUsuariosFilter" type="search" value="{{ request('filter', request('search.value')) }}" placeholder="Buscar por nombre, email o rol..." class="w-full border border-[#E7EAF0] dark:border-gray-700 dark:bg-gray-900 text-[#1E293B] dark:text-gray-200 rounded-[14px] px-4 py-3 text-[14px] focus:ring-2 focus:ring-[#2F80FF] outline-none transition-all">
                            </div>
                            <div>
                                <label for="tablaUsuariosRolFilter" class="block text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] mb-2">Filtrar por rol</label>
                                <select id="tablaUsuariosRolFilter" class="w-full border border-[#E7EAF0] dark:border-gray-700 dark:bg-gray-900 text-[#1E293B] dark:text-gray-200 rounded-[14px] px-4 py-3 text-[14px] focus:ring-2 focus:ring-[#2F80FF] outline-none transition-all">
                                    <option value=""{{ request('rol') === null ? ' selected' : '' }}>Todos los roles</option>
                                    <option value="admin"{{ request('rol') === 'admin' ? ' selected' : '' }}>Administrador</option>
                                    <option value="jefe_tecnico"{{ request('rol') === 'jefe_tecnico' ? ' selected' : '' }}>Jefe Técnico</option>
                                    <option value="tecnico"{{ request('rol') === 'tecnico' ? ' selected' : '' }}>Técnico</option>
                                </select>
                            </div>
                            <div class="flex items-end">
                                <button id="tablaUsuariosClearFilters" type="button" class="w-full inline-flex justify-center rounded-[14px] border border-[#E7EAF0] bg-white dark:bg-gray-900 text-[#1E293B] dark:text-gray-200 px-4 py-3 text-[14px] font-[600] hover:border-[#2F80FF] hover:text-[#2F80FF] transition-all">Limpiar filtros</button>
                            </div>
                        </div>
                        <table id="tablaUsuarios" class="min-w-full divide-y divide-[#E7EAF0] dark:divide-gray-700 opacity-0 transition-opacity duration-300">
                            <thead>
                                <tr>
                                    <th class="px-6 py-5 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Nombre</th>
                                    <th class="px-6 py-5 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Email</th>
                                    <th class="px-6 py-5 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Rol</th>
                                    <th class="px-6 py-5 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tabla-usuarios" class="divide-y divide-[#E7EAF0] dark:divide-gray-700 bg-white dark:bg-gray-800">
                                <!-- DataTables server-side inyectará las filas aquí -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
        
    <!-- Script de DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.8/css/dataTables.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.3.8/js/dataTables.min.js"></script>
    <script src="{{ asset('js/datatables-usuarios.js') }}"></script>
    
    <!-- Configuracion para gestionar usuarios -->
    <script>
        window.gestionUsuariosConfig = {
            buscarUrl: "{{ route('gestion.buscar_usuarios') }}",
            updateUrl: "{{ url('/gestion/update_usuarios') }}",
            destroyUrl: "{{ url('/gestion/destroy_usuarios') }}",
            currentUserId: {{ Auth::id() }}
        };
    </script>
    <script src="{{ asset('js/gestionar_usuario.js') }}"></script>

    <!-- Estilos personalizados para adaptar DataTables al tema -->
    <link rel="stylesheet" href="{{ asset('css/datatables.css') }}">
</x-app-layout>
