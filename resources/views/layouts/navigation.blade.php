<nav x-data="{ open: false }" class="bg-[#2a2a2a] shadow-[0_10px_30px_rgba(0,0,0,0.5)] sticky top-2 z-50 mt-4 mx-2 rounded-2xl border border-white/5">
    <!-- Primary Navigation Menu -->
    <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8">
        <div class="relative flex items-center justify-between h-16">

            <!-- Logo (izquierda) -->
            <div class="shrink-0 flex items-center">
                <a href="{{ route('dashboard') }}">
                    <img src="{{ asset('ptv.png') }}" alt="Logo"
                        class="h-12 w-auto hover:scale-105 transition-all duration-300">
                </a>
            </div>

            <!-- Navigation Links -->
            <div class="hidden sm:flex items-center gap-2 absolute left-1/2 -translate-x-1/2">

                @if(Auth::user()->rol === 'jefe_tecnico' || Auth::user()->rol === 'admin')

                    <!-- Dropdown Simulacros (hover) -->
                    <div x-data="{ hoverOpen: false }" @mouseenter="hoverOpen = true" @mouseleave="hoverOpen = false" class="relative">
                        <button class="flex items-center gap-1 px-4 py-2 border-b-2 border-transparent text-gray-400 hover:text-white hover:bg-white/5 hover:border-[#08B1A9] font-semibold rounded-xl transition-all duration-300 transform hover:-translate-y-0.5 text-xs uppercase tracking-wider cursor-pointer">
                            Simulacros
                            <svg class="h-3 w-3 transition-transform duration-200" :class="hoverOpen ? 'rotate-180' : ''" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>

                        <!-- Menú desplegable -->
                        <div x-show="hoverOpen"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                            class="absolute left-1/2 -translate-x-1/2 top-full mt-2 w-52 bg-[#1e1e1e] rounded-xl border border-white/10 shadow-[0_20px_40px_rgba(0,0,0,0.5)] overflow-hidden z-50"
                            style="display: none;"
                        >
                            <a href="{{ route('gestion.ver_simulacros') }}" class="flex items-center gap-2 px-4 py-3 text-xs font-semibold uppercase tracking-wider {{ request()->routeIs('gestion.ver_simulacros') ? 'text-[#08B1A9] bg-[#08B1A9]/10' : 'text-gray-400 hover:text-white hover:bg-white/5' }} transition-colors duration-150">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-6">
                                    <path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" />
                                    <path fill-rule="evenodd" d="M1.323 11.447C2.811 6.976 7.028 3.75 12.001 3.75c4.97 0 9.185 3.223 10.675 7.69.12.362.12.752 0 1.113-1.487 4.471-5.705 7.697-10.677 7.697-4.97 0-9.186-3.223-10.675-7.69a1.762 1.762 0 0 1 0-1.113ZM17.25 12a5.25 5.25 0 1 1-10.5 0 5.25 5.25 0 0 1 10.5 0Z" clip-rule="evenodd" />
                                </svg>
                                Ver simulacros
                            </a>
                            <a href="{{ route('gestion.configurar_simulacros') }}" class="flex items-center gap-2 px-4 py-3 text-xs font-semibold uppercase tracking-wider {{ request()->routeIs('gestion.configurar_simulacros') ? 'text-[#08B1A9] bg-[#08B1A9]/10' : 'text-gray-400 hover:text-white hover:bg-white/5' }} transition-colors duration-150">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-6">
                                    <path fill-rule="evenodd" d="M11.078 2.25c-.917 0-1.699.663-1.85 1.567L9.05 4.889c-.02.12-.115.26-.297.348a7.493 7.493 0 0 0-.986.57c-.166.115-.334.126-.45.083L6.3 5.508a1.875 1.875 0 0 0-2.282.819l-.922 1.597a1.875 1.875 0 0 0 .432 2.385l.84.692c.095.078.17.229.154.43a7.598 7.598 0 0 0 0 1.139c.015.2-.059.352-.153.43l-.841.692a1.875 1.875 0 0 0-.432 2.385l.922 1.597a1.875 1.875 0 0 0 2.282.818l1.019-.382c.115-.043.283-.031.45.082.312.214.641.405.985.57.182.088.277.228.297.35l.178 1.071c.151.904.933 1.567 1.85 1.567h1.844c.916 0 1.699-.663 1.85-1.567l.178-1.072c.02-.12.114-.26.297-.349.344-.165.673-.356.985-.57.167-.114.335-.125.45-.082l1.02.382a1.875 1.875 0 0 0 2.28-.819l.923-1.597a1.875 1.875 0 0 0-.432-2.385l-.84-.692c-.095-.078-.17-.229-.154-.43a7.614 7.614 0 0 0 0-1.139c-.016-.2.059-.352.153-.43l.84-.692c.708-.582.891-1.59.433-2.385l-.922-1.597a1.875 1.875 0 0 0-2.282-.818l-1.02.382c-.114.043-.282.031-.449-.083a7.49 7.49 0 0 0-.985-.57c-.183-.087-.277-.227-.297-.348l-.179-1.072a1.875 1.875 0 0 0-1.85-1.567h-1.843ZM12 15.75a3.75 3.75 0 1 0 0-7.5 3.75 3.75 0 0 0 0 7.5Z" clip-rule="evenodd" />
                                </svg>
                                Configurar simulacros
                            </a>
                            <a href="{{ route('gestion.asignarSimulacro') }}" class="flex items-center gap-2 px-4 py-3 text-xs font-semibold uppercase tracking-wider {{ request()->routeIs('gestion.asignarSimulacro') ? 'text-[#08B1A9] bg-[#08B1A9]/10' : 'text-gray-400 hover:text-white hover:bg-white/5' }} transition-colors duration-150">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-6">
                                    <path fill-rule="evenodd" d="M7.502 6h7.128A3.375 3.375 0 0 1 18 9.375v9.375a3 3 0 0 0 3-3V6.108c0-1.505-1.125-2.811-2.664-2.94a48.972 48.972 0 0 0-.673-.05A3 3 0 0 0 15 1.5h-1.5a3 3 0 0 0-2.663 1.618c-.225.015-.45.032-.673.05C8.662 3.295 7.554 4.542 7.502 6ZM13.5 3A1.5 1.5 0 0 0 12 4.5h4.5A1.5 1.5 0 0 0 15 3h-1.5Z" clip-rule="evenodd" />
                                    <path fill-rule="evenodd" d="M3 9.375C3 8.339 3.84 7.5 4.875 7.5h9.75c1.036 0 1.875.84 1.875 1.875v11.25c0 1.035-.84 1.875-1.875 1.875h-9.75A1.875 1.875 0 0 1 3 20.625V9.375Zm9.586 4.594a.75.75 0 0 0-1.172-.938l-2.476 3.096-.908-.907a.75.75 0 0 0-1.06 1.06l1.5 1.5a.75.75 0 0 0 1.116-.062l3-3.75Z" clip-rule="evenodd" />
                                </svg>
                                Asignar simulacro
                            </a>
                        </div>
                    </div>

                    @if(Auth::user()->rol === 'admin')
                        <a href="{{ route('gestion.dashboard') }}"
                            class="px-4 py-2 border-b-2 {{ request()->routeIs('gestion.dashboard') ? 'border-[#08B1A9] text-white' : 'border-transparent text-gray-400 hover:text-white hover:bg-white/5 hover:border-[#08B1A9]' }} font-semibold rounded-xl transition-all duration-300 transform hover:-translate-y-0.5 text-xs uppercase tracking-wider">
                            {{ __('Dashboard') }}
                        </a>
                        <a href="{{ route('gestion.crear_usuarios') }}"
                            class="px-4 py-2 border-b-2 {{ request()->routeIs('gestion.crear_usuarios') ? 'border-[#08B1A9] text-white' : 'border-transparent text-gray-400 hover:text-white hover:bg-white/5 hover:border-[#08B1A9]' }} font-semibold rounded-xl transition-all duration-300 transform hover:-translate-y-0.5 text-xs uppercase tracking-wider">
                            {{ __('Usuarios') }}
                        </a>
                        <a href="{{ route('gestion.subirPDF') }}"
                            class="px-4 py-2 border-b-2 {{ request()->routeIs('gestion.subirPDF') ? 'border-[#08B1A9] text-white' : 'border-transparent text-gray-400 hover:text-white hover:bg-white/5 hover:border-[#08B1A9]' }} font-semibold rounded-xl transition-all duration-300 transform hover:-translate-y-0.5 text-xs uppercase tracking-wider">
                            {{ __('Subir PDFs') }}
                        </a>
                    @endif
                @endif

                @if(Auth::user()->rol === 'tecnico')
                    <a href="{{ route('tecnico.ver_simulacros') }}"
                        class="px-4 py-2 border-b-2 {{ request()->routeIs('tecnico.ver_simulacros') ? 'border-[#08B1A9] text-white' : 'border-transparent text-gray-400 hover:text-white hover:bg-white/5 hover:border-[#08B1A9]' }} font-semibold rounded-xl transition-all duration-300 transform hover:-translate-y-0.5 text-xs uppercase tracking-wider">
                        {{ __('Mis Simulacros') }}
                    </a>
                @endif
            </div>

            <!-- Derecha: Usuario + Hamburger -->
            <div class="flex items-center gap-2">

                <!-- Settings Dropdown (desktop) -->
                <div class="hidden sm:flex sm:items-center">
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-xl text-white hover:bg-white/5 focus:outline-none transition ease-in-out duration-300">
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
                                <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                                    {{ __('Cerrar sesión') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>

            <!-- Hamburger -->
                <div class="-me-2 flex items-center sm:hidden">
                    <button @click="open = ! open"
                        class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-white hover:bg-white/5 focus:outline-none transition duration-150 ease-in-out">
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
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">

            @if(Auth::user()->rol === 'jefe_tecnico' || Auth::user()->rol === 'admin')

                <!-- Acordeón Simulacros (responsive) -->
                <div x-data="{ simOpen: false }">
                    <button @click="simOpen = !simOpen"
                        class="w-full flex items-center justify-between px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-400 hover:text-white hover:bg-white/5 transition-colors duration-150">
                        <span class="flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-6">
                                <path fill-rule="evenodd" d="M10.5 3A1.501 1.501 0 0 0 9 4.5h6A1.5 1.5 0 0 0 13.5 3h-3Zm-2.693.178A3 3 0 0 1 10.5 1.5h3a3 3 0 0 1 2.694 1.678c.497.042.992.092 1.486.15 1.497.173 2.57 1.46 2.57 2.929V19.5a3 3 0 0 1-3 3H6.75a3 3 0 0 1-3-3V6.257c0-1.47 1.073-2.756 2.57-2.93.493-.057.989-.107 1.487-.15Z" clip-rule="evenodd" />
                            </svg>                            
                            Simulacros
                        </span>
                        <svg class="h-3 w-3 transition-transform duration-200" :class="simOpen ? 'rotate-180' : ''" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                    </button>
                    <div x-show="simOpen"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 -translate-y-1"
                        class="bg-black/20 border-l-2 border-[#08B1A9]/30 ml-4"
                        style="display: none;"
                    >
                        <x-responsive-nav-link :href="route('gestion.ver_simulacros')" :active="request()->routeIs('gestion.ver_simulacros')">
                            {{ __('Ver simulacros') }}
                        </x-responsive-nav-link>
                        <x-responsive-nav-link :href="route('gestion.configurar_simulacros')" :active="request()->routeIs('gestion.configurar_simulacros')">
                            {{ __('Configurar simulacros') }}
                        </x-responsive-nav-link>
                        <x-responsive-nav-link :href="route('gestion.asignarSimulacro')" :active="request()->routeIs('gestion.asignarSimulacro')">
                            {{ __('Asignar simulacro') }}
                        </x-responsive-nav-link>
                    </div>
                </div>

                @if(Auth::user()->rol === 'admin')
                    <x-responsive-nav-link :href="route('gestion.dashboard')" :active="request()->routeIs('gestion.dashboard')">
                        {{ __('Dashboard') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('gestion.crear_usuarios')" :active="request()->routeIs('gestion.crear_usuarios')">
                        {{ __('Gestionar usuarios') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('gestion.subirPDF')" :active="request()->routeIs('gestion.subirPDF')">
                        {{ __('Subir PDFs') }}
                    </x-responsive-nav-link>
                @endif
            @endif

            @if(Auth::user()->rol === 'tecnico')
                <x-responsive-nav-link :href="route('tecnico.ver_simulacros')" :active="request()->routeIs('tecnico.ver_simulacros')">
                    {{ __('Mis simulacros') }}
                </x-responsive-nav-link>
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-white/10">
            <div class="px-4">
                <div class="font-medium text-base text-white">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Perfil') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                        {{ __('Cerrar sesión') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>