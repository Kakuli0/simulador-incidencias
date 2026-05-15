<x-app-layout>
    <main class="py-8 px-6">
        <!-- Fila de recuadros -->
        <div class="flex flex-wrap gap-4">

            <!-- Tarjeta: Total Usuarios -->
            <div class="flex-1 min-w-[160px] bg-white rounded-lg shadow-sm border border-gray-200 px-5 pt-4 flex flex-col overflow-hidden text-center">
                <p class="text-[11px] font-bold uppercase tracking-widest text-gray-500">Total Usuarios</p>
                <p class="text-5xl font-bold text-green-500 leading-none mt-2">{{ $total_usuarios }}</p>
                <p class="text-[11px] text-gray-400 mt-1 mb-3">Registrados en el sistema</p>
                <div class="h-1 bg-green-500 -mx-5 mt-auto"></div>
            </div>

            <!-- Tarjeta: Simulacros Hoy -->
            <div class="flex-1 min-w-[160px] bg-white rounded-lg shadow-sm border border-gray-200 px-5 pt-4 flex flex-col overflow-hidden text-center">
                <p class="text-[11px] font-bold uppercase tracking-widest text-gray-500">Simulacros Hoy</p>
                <p class="text-5xl font-bold text-yellow-500 leading-none mt-2">{{ $total_simulacros_hoy }}</p>
                <p class="text-[11px] text-gray-400 mt-1 mb-3">Realizados en el día</p>
                <div class="h-1 bg-yellow-500 -mx-5 mt-auto"></div>
            </div>

            <!-- Tarjeta: Total Simulacros -->
            <div class="flex-1 min-w-[160px] bg-white rounded-lg shadow-sm border border-gray-200 px-5 pt-4 flex flex-col overflow-hidden text-center">
                <p class="text-[11px] font-bold uppercase tracking-widest text-gray-500">Total Simulacros</p>
                <p class="text-5xl font-bold text-green-500 leading-none mt-2">{{ $total_simulacros }}</p>
                <p class="text-[11px] text-gray-400 mt-1 mb-3">Completados en total</p>
                <div class="h-1 bg-green-500 -mx-5 mt-auto"></div>
            </div>

            <!-- Tarjeta: Modos Activos -->
            <div class="flex-1 min-w-[160px] bg-white rounded-lg shadow-sm border border-gray-200 px-5 pt-4 flex flex-col overflow-hidden text-center">
                <p class="text-[11px] font-bold uppercase tracking-widest text-gray-500">Modos Activos</p>
                <p class="text-5xl font-bold text-blue-500 leading-none mt-2">{{ $total_modos }}</p>
                <p class="text-[11px] text-gray-400 mt-1 mb-3">Simulacros configurados</p>
                <div class="h-1 bg-blue-500 -mx-5 mt-auto"></div>
            </div>

            <!-- Tarjeta: PDFs -->
            <div class="flex-1 min-w-[160px] bg-white rounded-lg shadow-sm border border-gray-200 px-5 pt-4 flex flex-col overflow-hidden text-center">
                <p class="text-[11px] font-bold uppercase tracking-widest text-gray-500">PDFs Agregados</p>
                <p class="text-5xl font-bold text-orange-500 leading-none mt-2">{{ $total_pdfs }}</p>
                <p class="text-[11px] text-gray-400 mt-1 mb-3">Documentos en la BD</p>
                <div class="h-1 bg-orange-500 -mx-5 mt-auto"></div>
            </div>
        </div>

        <!-- Graficos -->
        <div class="flex flex-wrap gap-4">
            <!-- Segun la cantidad de modos, cuantos simulacros se han hecho en cada modo -->
            
        </div>

        <br>
        <br>
        <br>

        <br>
        <br>
        <br>
        <br>
        <br>
        <br>
        <br>
        <br>
        <br>
        <br>
        <br>
        <br>
        <br>

        
    </main>

    <footer class="py-8 px-6">
        <!-- Fila de botones -->
        <div class="flex flex-wrap gap-4">
            <!-- Boton de ver usuarios -->
            <a href="#" class="flex-1 min-w-[160px] bg-white rounded-lg shadow-sm border p-6 border-gray-200 flex flex-col overflow-hidden text-center">
                <p class="text-[18px] font-bold uppercase tracking-widest text-gray-500">Ver Usuarios</p>
            </a>

            <!-- Boton de ver simulacros -->
            <a href="{{route('gestion.ver_simulacros')}}" class="flex-1 min-w-[160px] bg-white rounded-lg shadow-sm border p-6 border-gray-200 flex flex-col overflow-hidden text-center">
                <p class="text-[18px] font-bold uppercase tracking-widest text-gray-500">Ver Simulacros</p>
            </a>

            <!-- Boton de ver asignaciones -->
            <a href="#" class="flex-1 min-w-[160px] bg-white rounded-lg shadow-sm border p-6 border-gray-200 flex flex-col overflow-hidden text-center">
                <p class="text-[18px] font-bold uppercase tracking-widest text-gray-500">Ver Asignaciones</p>
            </a>

            <!-- Boton de ver PDFs -->
            <a href="#" class="flex-1 min-w-[160px] bg-white rounded-lg shadow-sm border p-6 border-gray-200 flex flex-col overflow-hidden text-center">
                <p class="text-[18px] font-bold uppercase tracking-widest text-gray-500">Ver PDFs</p>
            </a>
        </div>
    </footer>
</x-app-layout>