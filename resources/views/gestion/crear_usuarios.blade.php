<x-app-layout>
    <div class="py-12 ">
       @if (session('success'))
            <p
                x-data="{ show: true }"
                x-show="show"
                x-transition 
                x-init="setTimeout(() => show = false, 2000)"
                class="text-lg font-bold text-green-600 dark:text-green-400 bg-green-300 flex justify-center mb-4"
            >{{ session('success') }}</p>
        @endif
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col lg:flex-row lg:justify-center items-center lg:items-start space-y-8 lg:space-y-0 lg:space-x-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg flex justify-center w-full max-w-md">
                <div class="p-6 text-gray-900 dark:text-gray-100">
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
            <div class="w-full lg:w-[800px]">
                <!-- Tabla de Resultados -->
                <div class="bg-white dark:bg-gray-800 rounded-[24px] overflow-hidden border border-[#E7EAF0] dark:border-gray-700" style="box-shadow: 0 4px 12px rgba(0,0,0,.04), 0 8px 24px rgba(0,0,0,.06);">
                    <div class="overflow-x-auto p-4">
                        <table id="tablaUsuarios" class="min-w-full divide-y divide-[#E7EAF0] dark:divide-gray-700">
                            <thead>
                                <tr>
                                    <th class="px-6 py-5 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Nombre</th>
                                    <th class="px-6 py-5 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Email</th>
                                    <th class="px-6 py-5 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Rol</th>
                                    <th class="px-6 py-5 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tabla-usuarios" class="divide-y divide-[#E7EAF0] dark:divide-gray-700 bg-white dark:bg-gray-800">
                                @foreach ($usuarios as $usuario)
                                @php
                                    $rol = $usuario->rol;
                                    if($rol === 'admin') $rol = 'Administrador';
                                    elseif($rol === 'jefe_tecnico') $rol = 'Jefe Técnico';
                                    elseif($rol === 'tecnico') $rol = 'Técnico';
                                @endphp
                                    <tr id="user-row-{{ $usuario->id }}" class="hover:bg-[#F5F6F8] dark:hover:bg-gray-900/30 transition-colors group">
                                        <td class="px-6 py-6">
                                            <span class="text-[15px] font-[700] text-[#1E293B] dark:text-gray-200">{{ $usuario->name }}</span>
                                        </td>
                                        <td class="px-6 py-6">
                                            <span class="text-[14px] font-[500] text-[#64748B] dark:text-gray-400">{{ $usuario->email }}</span>
                                        </td>
                                        <td class="px-6 py-6">
                                            <span class="px-4 py-1.5 rounded-full text-[11px] font-[800] uppercase tracking-wider 
                                                {{ $rol === 'Técnico' ? 'bg-[#2F80FF]/10 text-[#2F80FF]' : '' }}
                                                {{ $rol === 'Jefe Técnico' ? 'bg-[#9333EA]/10 text-[#9333EA]' : '' }}
                                                {{ $rol === 'Administrador' ? 'bg-[#EF4444]/10 text-[#EF4444]' : '' }}">
                                                {{ $rol }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-6">
                                            <div class="flex gap-3">
                                                <button onclick="editUser({{ json_encode($usuario) }})" class="text-[#2F80FF] hover:text-[#1E40AF] transition-colors" title="Editar">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                                </button>
                                                @if($usuario->id !== Auth::id())
                                                    <form action="{{ route('gestion.destroy_usuarios', $usuario->id) }}" method="POST" class="inline" onsubmit="return confirm('¿Estás seguro de que quieres eliminar este usuario?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-[#EF4444] hover:text-[#DC2626] transition-colors" title="Eliminar">
                                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
    <script>
        const form = document.getElementById('user-form');
        const formTitle = document.getElementById('form-title');
        const formDescription = document.getElementById('form-description');
        const submitButton = document.getElementById('submit-button');
        const cancelButton = document.getElementById('cancel-button');
        const methodField = document.getElementById('method-field');
        const passwordField = document.getElementById('password');
        const passwordConfirmField = document.getElementById('password_confirmation');
        const passwordHint = document.getElementById('password-hint');

        const originalAction = form.action;

        function editUser(user) {
            formTitle.innerText = 'Editar Usuario: ' + user.name;
            formDescription.innerText = 'Modifica los datos del usuario seleccionado.';
            submitButton.innerText = 'Actualizar Usuario';
            cancelButton.classList.remove('hidden');
            passwordHint.classList.remove('hidden');
            
            // Llenar campos
            document.getElementById('name').value = user.name;
            document.getElementById('email').value = user.email;
            document.getElementById('rol').value = user.rol;
            
            // Cambiar acción del formulario
            form.action = `{{ url('/gestion/update_usuarios') }}/${user.id}`;
            methodField.innerHTML = '<input type="hidden" name="_method" value="PATCH">';
            
            // Password ya no es obligatorio al editar
            passwordField.required = false;
            passwordConfirmField.required = false;

            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        cancelButton.addEventListener('click', () => {
            resetForm();
        });

        function resetForm() {
            formTitle.innerText = '{{ __('Añadir Nuevo Usuario') }}';
            formDescription.innerText = '{{ __('Completa la información para registrar un nuevo usuario en el sistema.') }}';
            submitButton.innerText = '{{ __('Crear Usuario') }}';
            cancelButton.classList.add('hidden');
            passwordHint.classList.add('hidden');
            
            form.reset();
            form.action = originalAction;
            methodField.innerHTML = '';
            passwordField.required = true;
            passwordConfirmField.required = true;
        }

        let timeout = null;
        document.getElementById('buscar').addEventListener('input', function() {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                const buscar = this.value;
                fetch(`{{ route('gestion.buscar_usuarios') }}?buscar=${buscar}`)
                    .then(response => response.json())
                    .then(usuarios => {
                        const tbody = document.getElementById('tabla-usuarios');
                        tbody.innerHTML = '';
                        usuarios.forEach(usuario => {
                            let rol = usuario.rol;                            
                            if(rol === 'admin') rol = 'Administrador';
                            else if(rol === 'jefe_tecnico') rol = 'Jefe Técnico';
                            else rol = 'Técnico';
                           
                            const isCurrentUser = usuario.id == {{ Auth::id() }};
                            let rolColor = '';
                            if(rol === 'Técnico') rolColor = 'bg-[#2F80FF]/10 text-[#2F80FF]';
                            else if(rol === 'Jefe Técnico') rolColor = 'bg-[#9333EA]/10 text-[#9333EA]';
                            else if(rol === 'Administrador') rolColor = 'bg-[#EF4444]/10 text-[#EF4444]';
                           
                            const deleteButton = isCurrentUser ? '' : `
                                <form action="{{ url('/gestion/destroy_usuarios') }}/${usuario.id}" method="POST" class="inline" onsubmit="return confirm('¿Estás seguro de que quieres eliminar este usuario?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[#EF4444] hover:text-[#DC2626] transition-colors" title="Eliminar">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                            `;

                            tbody.innerHTML += `
                                <tr class="hover:bg-[#F5F6F8] dark:hover:bg-gray-900/30 transition-colors group">
                                    <td class="px-6 py-6">
                                        <span class="text-[15px] font-[700] text-[#1E293B] dark:text-gray-200">${usuario.name}</span>
                                    </td>
                                    <td class="px-6 py-6">
                                        <span class="text-[14px] font-[500] text-[#64748B] dark:text-gray-400">${usuario.email}</span>
                                    </td>
                                    <td class="px-6 py-6">
                                        <span class="px-4 py-1.5 rounded-full text-[11px] font-[800] uppercase tracking-wider ${rolColor}">
                                            ${rol}
                                        </span>
                                    </td>
                                    <td class="px-6 py-6">
                                        <div class="flex gap-3">
                                            <button onclick='editUser(${JSON.stringify(usuario)})' class="text-[#2F80FF] hover:text-[#1E40AF] transition-colors" title="Editar">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            </button>
                                            ${deleteButton}
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });
                    });
            }, 300);
        });
    </script>

    <!-- Script de DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.8/css/dataTables.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.3.8/js/dataTables.min.js"></script>
    <script src="{{ asset('js/datatables-usuarios.js') }}"></script>

    <!-- Estilos personalizados para adaptar DataTables al tema -->
    <link rel="stylesheet" href="{{ asset('css/datatables.css') }}">
</x-app-layout>
