{{-- Vista para la configuración de la Autenticación en Dos Pasos (Google Authenticator) --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Autenticación en dos pasos (2FA)') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    <header>
                        <h2 class="text-lg font-medium text-gray-900">
                            {{ __('Configurar Google Authenticator') }}
                        </h2>

                        <p class="mt-1 text-sm text-gray-600">
                            {{ __('Aumenta la seguridad de tu cuenta usando una aplicación de autenticación para generar códigos de acceso únicos.') }}
                        </p>
                    </header>

                    @unless (Auth::user()->google2fa_secret)
                        <div class="mt-6 space-y-4">
                            <p class="text-sm font-semibold text-gray-700">
                                {{ __('1. Escanea este código QR con tu aplicación de Google Authenticator:') }}
                            </p>
                            
                            <div class="flex justify-center p-4 bg-gray-100 rounded-lg">
                                {!! $qr_code !!}
                            </div>

                            <p class="text-sm text-gray-600">
                                {{ __('O introduce esta clave manualmente: ') }} <span class="font-mono font-bold">{{ $secret }}</span>
                            </p>

                            <form method="POST" action="{{ route('2fa.activate') }}" class="mt-6 space-y-6">
                                @csrf

                                <div>
                                    <x-input-label for="one_time_password" :value="__('2. Introduce el código de 6 dígitos que aparece en la app:')" />
                                    <x-text-input id="one_time_password" name="one_time_password" type="text" class="mt-1 block w-full" autocomplete="one-time-password" />
                                    <x-input-error class="mt-2" :messages="$errors->get('one_time_password')" />
                                </div>

                                <div class="flex items-center gap-4">
                                    <x-primary-button>{{ __('Activar 2FA') }}</x-primary-button>
                                </div>
                            </form>
                        </div>
                    @else
                        <div class="mt-6">
                            <div class="flex items-center p-4 mb-4 text-green-800 border-t-4 border-green-300 bg-green-50" role="alert">
                                <svg class="flex-shrink-0 w-4 h-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                                  <path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM9.5 4a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM12 15H8a1 1 0 0 1 0-2h1v-3H8a1 1 0 0 1 0-2h2a1 1 0 0 1 1 1v4h1a1 1 0 0 1 0 2Z"/>
                                </svg>
                                <div class="ms-3 text-sm font-medium">
                                  {{ __('La autenticación en dos pasos ya está activada en tu cuenta.') }}
                                </div>
                            </div>

                            <form method="POST" action="{{ route('2fa.deactivate') }}" class="mt-6">
                                @csrf
                                @method('DELETE')

                                <p class="text-sm text-gray-600 mb-4">
                                    {{ __('Si desactivas la autenticación en dos pasos, tu cuenta será menos segura.') }}
                                </p>

                                <x-danger-button onclick="return confirm('¿Estás seguro de que quieres desactivar la protección 2FA?')">
                                    {{ __('Desactivar 2FA') }}
                                </x-danger-button>
                            </form>
                        </div>
                    @endunless
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
