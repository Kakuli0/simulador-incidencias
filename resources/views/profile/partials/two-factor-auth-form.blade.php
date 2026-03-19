{{-- Formulario parcial para mostrar el estado del 2FA en el perfil --}}
<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
            {{ __('Autenticación en dos pasos') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            {{ __('Añade una capa extra de seguridad a tu cuenta usando Google Authenticator.') }}
        </p>
    </header>

    <div class="mt-6 flex items-center gap-4">
        @if (Auth::user()->google2fa_secret)
            <div class="flex items-center text-green-600 font-semibold mb-2">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                {{ __('Activado') }}
            </div>
            <a href="{{ route('2fa.show') }}" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-500 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 disabled:opacity-25 transition ease-in-out duration-150">
                {{ __('Gestionar 2FA') }}
            </a>
        @else
            <a href="{{ route('2fa.show') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-gray-300 dark:border-gray-500 rounded-md font-semibold text-xs text-dark uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                {{ __('Configurar 2FA') }}
            </a>
        @endif

        @if (session('status') === 'two-factor-enabled')
            <p
                x-data="{ show: true }"
                x-show="show"
                x-transition
                x-init="setTimeout(() => show = false, 2000)"
                class="text-sm text-gray-600 dark:text-gray-400"
            >{{ __('Activado correctamente.') }}</p>
        @elseif (session('status') === 'two-factor-disabled')
            <p
                x-data="{ show: true }"
                x-show="show"
                x-transition
                x-init="setTimeout(() => show = false, 2000)"
                class="text-sm text-red-600 dark:text-red-400"
            >{{ __('Desactivado correctamente.') }}</p>
        @endif
    </div>
</section>
