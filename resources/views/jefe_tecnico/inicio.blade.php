<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Panel Jefe Técnico</title>
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body class="bg-gray-50 min-h-screen font-sans antialiased text-gray-800">

        <!-- Menu Superior -->
        <nav class="bg-slate-200 shadow-sm rounded-b-2xl">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-center flex-wrap h-24 items-center gap-6 sm:gap-10">
                    <!-- Opción 1: Modificar modos -->
                    <a href="#" class="px-8 py-3 bg-sky-300 hover:bg-sky-400 text-sky-900 font-semibold rounded-lg shadow-sm transition-all duration-300 transform hover:-translate-y-1">
                        Modificar modos
                    </a>
                    
                    <!-- Opción 2: Ver simulacros -->
                    <a href="#" class="px-8 py-3 bg-emerald-300 hover:bg-emerald-400 text-emerald-900 font-semibold rounded-lg shadow-sm transition-all duration-300 transform hover:-translate-y-1">
                        Ver simulacros
                    </a>
                </div>
            </div>
        </nav>

        <!-- Lista de Modos -->
        <main class="flex flex-col items-center justify-center mt-20 px-4 pb-12">
            <div class="w-full max-w-sm flex flex-col gap-6">
                
                <!-- Por cada modo creado en la base de datos, se mostrará un botón con el nombre del modo. -->
                @foreach ($modos as $modo)
                    <a href="#" class="w-full bg-slate-200/90 hover:bg-slate-300 text-slate-800 font-bold text-lg text-center py-5 rounded-xl shadow border border-slate-300/50 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-lg hover:shadow-slate-300/50">
                        {{ $modo->nombre }}
                    </a>
                @endforeach
            </div>
        </main>
    </body>
</html>