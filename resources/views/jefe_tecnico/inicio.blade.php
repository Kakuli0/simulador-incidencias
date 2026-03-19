<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Panel Jefe Técnico</title>
        <script src="https://cdn.tailwindcss.com"></script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white min-h-screen font-sans antialiased text-gray-800">

        <!-- Menu -->
        <nav class="bg-[#181818] border-b border-gray-100 shadow-sm sticky top-0 z-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-20 items-center">

                    <!-- Logo -->
                    <img src="{{ asset('ptv.png') }}" alt="Logo" class="h-12">

                    <!-- Opciones -->
                    <div class="flex flex-wrap h-24 items-center gap-4 sm:gap-6">
                        
                        <!-- Modificar modos -->
                        <a href="#" class="px-6 py-2.5 bg-[#08B1A9] text-white font-semibold rounded transition-all duration-300 transform hover:-translate-y-0.5">
                            Modificar modos
                        </a>
                        
                        <!-- Ver simulacros -->
                        <a href="#" class="px-6 py-2.5 bg-[#08B1A9] text-white font-semibold rounded transition-all duration-300 transform hover:-translate-y-0.5">
                            Ver simulacros
                        </a>
                    </div>

                    <!-- Dropdown usuario (Breeze) -->
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-none transition ease-in-out duration-150">
                                <div>{{ Auth::user()->name }}</div>

                                <div class="ms-1">
                                    <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">
                                {{ __('Perfil') }}
                            </x-dropdown-link>

                            <!-- Authentication -->
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf

                                <x-dropdown-link :href="route('logout')"
                                        onclick="event.preventDefault();
                                                    this.closest('form').submit();">
                                    {{ __('Salir') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>
            </div>
        </nav>

        <!-- Contenido -->
        <main class="flex flex-col items-center justify-center mt-16 px-4 pb-12">
            
            <!-- Modos -->
            <div class="w-full max-w-md flex flex-col gap-4">
               
                <!-- Por cada modo creado en la base de datos, se mostrará un botón con el nombre del modo. -->
                @if ($modos)
                    @foreach ($modos as $modo)
                        <a href="#" class="group relative w-full bg-[#08B1A9] text-white font-semibold text-lg py-6 px-8 rounded transition-all duration-300 hover:shadow-xl hover:-translate-y-1 flex items-center justify-between">
                            <span class="flex justify-center z-10">{{ $modo->nombre }}</span>
                        </a>
                    @endforeach
                @else
                    <p class="text-center text-gray-500 italic">No hay modos creados</p>
                @endif
            </div>
        </main>
    </body>
</html>