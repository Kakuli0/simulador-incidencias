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
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                            {{ __('Añadir Nuevo Usuario') }}
                        </h3>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            {{ __('Completa la información para registrar un nuevo usuario en el sistema.') }}
                        </p>
                    </header>

                    <form action="{{ route('gestion.store_usuarios') }}" method="POST" class="mt-6 space-y-6 max-w-xl">
                        @csrf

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
                            <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" required autocomplete="new-password" />
                            <x-input-error class="mt-2" :messages="$errors->get('password')" />
                        </div>

                         <!-- Confirmar Contraseña -->
                         <div>
                            <x-input-label for="password_confirmation" :value="__('Confirmar Contraseña')" />
                            <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" required autocomplete="new-password" />
                            <x-input-error class="mt-2" :messages="$errors->get('password_confirmation')" />
                        </div>

                        <!-- Rol -->
                        <div>
                            <x-input-label for="rol" :value="__('Rol')" />
                            <select id="rol" name="rol" class="mt-1 block w-full" required>
                                <option value="">Selecciona un rol</option>
                                <option value="admin">Administrador</option>
                                <option value="jefe_tecnico">Jefe Técnico</option>
                                <option value="tecnico">Técnico</option>
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('rol')" />
                        </div>

                        <div class="flex items-center gap-4">
                            <x-primary-button>{{ __('Crear Usuario') }}</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="w-full lg:w-[700px]">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg w-full">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <header class="mb-6">
                        <h3 class="text-lg font-medium text-center text-gray-900 dark:text-gray-100">
                            {{ __('Usuarios Registrados') }}
                        </h3>
                        <p class="mt-1 text-sm text-center text-gray-600 dark:text-gray-400">
                            {{ __('Lista de usuarios registrados en el sistema.') }}
                        </p>
                    </header>
                    <div class="mb-4">
                        <x-text-input type="text" name="buscar" id="buscar" placeholder="Buscar por nombre..." class="w-full" />
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm sm:text-base">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2 bg-gray-200 dark:bg-gray-700 text-left">Nombre</th>
                                    <th class="px-4 py-2 bg-gray-200 dark:bg-gray-700 text-left">Email</th>
                                    <th class="px-4 py-2 bg-gray-200 dark:bg-gray-700 text-left">Rol</th>
                                </tr>
                            </thead>
                            <tbody id="tabla-usuarios">
                                @foreach ($usuarios as $usuario)
                                @php
                                    $rol = $usuario->rol;
                                    if($rol === 'admin') $rol = 'Administrador';
                                    elseif($rol === 'jefe_tecnico') $rol = 'Jefe Técnico';
                                    elseif($rol === 'tecnico') $rol = 'Técnico';
                                @endphp
                                    <tr>
                                        <td class="px-4 py-2 border border-gray-200 whitespace-nowrap">{{ $usuario->name }}</td>
                                        <td class="px-4 py-2 border border-gray-200 whitespace-nowrap">{{ $usuario->email }}</td>
                                        <td class="px-4 py-2 border border-gray-200 whitespace-nowrap">{{ $rol }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        </div>
        
    </div>
    <script>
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
                            // Formatear nombres de roles
                            if(rol === 'admin') rol = 'Administrador';
                            else if(rol === 'jefe_tecnico') rol = 'Jefe Técnico';
                            else rol = 'Técnico';
                           

                            tbody.innerHTML += `
                                <tr>
                                    <td class="px-4 py-2 border border-gray-200 whitespace-nowrap">${usuario.name}</td>
                                    <td class="px-4 py-2 border border-gray-200 whitespace-nowrap">${usuario.email}</td>
                                    <td class="px-4 py-2 border border-gray-200 whitespace-nowrap">${rol}</td>
                                </tr>
                            `;
                        });
                    });
            }, 300); // 300ms de retraso
        });
    </script>
</x-app-layout>
