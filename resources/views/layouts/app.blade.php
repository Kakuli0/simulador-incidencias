<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Simulador de incidencias') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        
        <!-- Letra en negrita -->
        <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        
        <!-- Tipo de letra -->
        <style>
            body {
                font-family: 'Montserrat', sans-serif;
                background-color: #d5f0ef;
            }
        </style>
    </head>
    <body class="antialiased">
        <div class="min-h-screen bg-[#d5f0ef] dark:bg-gray-900">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white dark:bg-gray-800 shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>

        <!-- Script global para ocultar alertas de sesión después de 5 segundos -->
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    const alerts = document.querySelectorAll('.obj-alert, #flash-message, [role="alert"], #alert-error, #alert-success');
                    alerts.forEach(alert => {
                        // Añadir transición suave si no la tiene
                        alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                        alert.style.opacity = '0';
                        alert.style.transform = 'translateY(-10px)';
                        
                        // Eliminar del DOM después de que termine la animación
                        setTimeout(() => alert.remove(), 500);
                    });
                }, 5000);
            });
        </script>
    </body>
</html>
