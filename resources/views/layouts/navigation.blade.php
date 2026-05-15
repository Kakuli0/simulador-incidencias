<nav x-data="{ open: false }" class="bg-[#2a2a2a] shadow-[0_10px_30px_rgba(0,0,0,0.5)] sticky top-2 z-50 mt-4 mx-2 rounded-2xl border border-white/5">
    <!-- Primary Navigation Menu -->
    <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <img src="{{ asset('ptv.png') }}" alt="Logo"
                            class="h-12 w-auto hover:scale-105 transition-all duration-300">
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-4 sm:-my-px sm:ms-10 sm:flex items-center">
                    @if(Auth::user()->rol === 'jefe_tecnico' || Auth::user()->rol === 'admin')
                        <a href="{{ route('gestion.ver_simulacros') }}"
                            class="px-4 py-2 border-b-2 {{ request()->routeIs('gestion.ver_simulacros') ? 'border-[#08B1A9] text-white shadow-lg shadow-[#08B1A9]/20' : 'border-transparent text-gray-400 hover:text-white hover:bg-white/5 hover:border-[#08B1A9]' }} font-semibold rounded-xl transition-all duration-300 transform hover:-translate-y-0.5 text-xs uppercase tracking-wider">
                            {{ __('Ver simulacros') }}
                        </a>
                        <a href="{{ route('gestion.configurar_simulacros') }}"
                            class="px-4 py-2 border-b-2 {{ request()->routeIs('gestion.configurar_simulacros') ? 'border-[#08B1A9] text-white shadow-lg shadow-[#08B1A9]/20' : 'border-transparent text-gray-400 hover:text-white hover:bg-white/5 hover:border-[#08B1A9]' }} font-semibold rounded-xl transition-all duration-300 transform hover:-translate-y-0.5 text-xs uppercase tracking-wider">
                            {{ __('Configurar simulacros') }}
                        </a>
                        <a href="{{ route('gestion.asignarSimulacro') }}"
                            class="px-4 py-2 border-b-2 {{ request()->routeIs('gestion.asignarSimulacro') ? 'border-[#08B1A9] text-white shadow-lg shadow-[#08B1A9]/20' : 'border-transparent text-gray-400 hover:text-white hover:bg-white/5 hover:border-[#08B1A9]' }} font-semibold rounded-xl transition-all duration-300 transform hover:-translate-y-0.5 text-xs uppercase tracking-wider">
                            {{ __('Asignar simulacro') }}
                        </a>
                        @if(Auth::user()->rol === 'admin')
                            <a href="{{ route('gestion.crear_usuarios') }}"
                                class="px-4 py-2 border-b-2 {{ request()->routeIs('gestion.crear_usuarios') ? 'border-[#08B1A9] text-white shadow-lg shadow-[#08B1A9]/20' : 'border-transparent text-gray-400 hover:text-white hover:bg-white/5 hover:border-[#08B1A9]' }} font-semibold rounded-xl transition-all duration-300 transform hover:-translate-y-0.5 text-xs uppercase tracking-wider">
                                {{ __('Gestionar usuarios') }}
                            </a>
                            <a href="{{ route('gestion.subirPDF') }}"
                                class="px-4 py-2 border-b-2 {{ request()->routeIs('gestion.subirPDF') ? 'border-[#08B1A9] text-white shadow-lg shadow-[#08B1A9]/20' : 'border-transparent text-gray-400 hover:text-white hover:bg-white/5 hover:border-[#08B1A9]' }} font-semibold rounded-xl transition-all duration-300 transform hover:-translate-y-0.5 text-xs uppercase tracking-wider">
                                {{ __('Subir PDFs') }}
                            </a>
                            <a href="{{ route('gestion.dashboard') }}"
                                class="px-4 py-2 border-b-2 {{ request()->routeIs('gestion.dashboard') ? 'border-[#08B1A9] text-white shadow-lg shadow-[#08B1A9]/20' : 'border-transparent text-gray-400 hover:text-white hover:bg-white/5 hover:border-[#08B1A9]' }} font-semibold rounded-xl transition-all duration-300 transform hover:-translate-y-0.5 text-xs uppercase tracking-wider">
                                {{ __('Dashboard') }}
                            </a>
                        @endif
                    @endif

                    @if(Auth::user()->rol === 'tecnico')
                        <a href="{{ route('tecnico.ver_simulacros') }}"
                            class="px-4 py-2 border-b-2 {{ request()->routeIs('tecnico.ver_simulacros') ? 'border-[#08B1A9] text-white shadow-lg shadow-[#08B1A9]/20' : 'border-transparent text-gray-400 hover:text-white hover:bg-white/5 hover:border-[#08B1A9]' }} font-semibold rounded-xl transition-all duration-300 transform hover:-translate-y-0.5 text-xs uppercase tracking-wider">
                            {{ __('Ver mis Simulacros') }}
                        </a>
                    @endif
                </div>

            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button
                            class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-xl text-white dark:text-gray-400 hover:bg-white/5 focus:outline-none transition ease-in-out duration-300">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                        clip-rule="evenodd" />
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

                            <x-dropdown-link :href="route('logout')" onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Cerrar sesión') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open"
                    class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-900 focus:outline-none focus:bg-gray-100 dark:focus:bg-gray-900 focus:text-gray-500 dark:focus:text-gray-400 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex"
                            stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round"
                            stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            @if(Auth::user()->rol === 'jefe_tecnico' || Auth::user()->rol === 'admin')
                <x-responsive-nav-link :href="route('gestion.ver_simulacros')"
                    :active="request()->routeIs('gestion.ver_simulacros')">
                    {{ __('Ver simulacros') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('gestion.configurar_simulacros')"
                    :active="request()->routeIs('gestion.configurar_simulacros')">
                    {{ __('Configurar simulacros') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('gestion.asignarSimulacro')"
                    :active="request()->routeIs('gestion.asignarSimulacro')">
                    {{ __('Asignar simulacro') }}
                </x-responsive-nav-link>
                @if(Auth::user()->rol === 'admin')
                    <x-responsive-nav-link :href="route('gestion.crear_usuarios')"
                        :active="request()->routeIs('gestion.crear_usuarios')">
                        {{ __('Gestionar usuarios') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('gestion.subirPDF')" :active="request()->routeIs('gestion.subirPDF')">
                        {{ __('Subir PDFs') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('gestion.dashboard')" :active="request()->routeIs('gestion.dashboard')">
                        {{ __('Dashboard') }}
                    </x-responsive-nav-link>
                @endif
            @endif

            @if(Auth::user()->rol === 'tecnico')
                <x-responsive-nav-link :href="route('tecnico.ver_simulacros')"
                    :active="request()->routeIs('tecnico.ver_simulacros')">
                    {{ __('Ver mis simulacros') }}
                </x-responsive-nav-link>
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200 dark:border-gray-600">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800 dark:text-gray-200">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Perfil') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')" onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Cerrar sesión') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>