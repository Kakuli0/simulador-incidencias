<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Panel Jefe Técnico</title>
        <script src="https://cdn.tailwindcss.com"></script>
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