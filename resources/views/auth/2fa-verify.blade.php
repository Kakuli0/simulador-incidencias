{{-- Vista de verificación de 2FA durante el inicio de sesión --}}
<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        {{ __('Se ha activado la autenticación de dos pasos. Por favor, introduce el código de Google Authenticator para continuar.') }}
    </div>

    <!-- Estado de la sesión -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('2fa.verify') }}">
        @csrf

        <!-- Código de un solo uso -->
        <div>
            <x-input-label for="one_time_password" :value="__('Código de Seguridad')" />
            <x-text-input id="one_time_password" class="block mt-1 w-full" type="text" name="one_time_password" required autofocus autocomplete="one-time-password" />
            <x-input-error :messages="$errors->get('one_time_password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button class="ml-3">
                {{ __('Verificar y Entrar') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
