<x-app-layout>
    <main class="py-8 px-6 space-y-6">

        <!-- Título y buscador -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <h1 class="text-2xl font-bold text-gray-800 uppercase tracking-widest">Buscar Usuario</h1>

            <!-- Formulario de búsqueda -->
            <form action="{{ route('gestion.ver_usuario_especifico') }}" method="GET"
                  class="flex items-center gap-2">
                <input
                    type="text"
                    name="nombre"
                    value="{{ $busqueda }}"
                    placeholder="Nombre del técnico..."
                    class="border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400 w-64"
                    autofocus
                >
                <button type="submit"
                        class="bg-blue-500 hover:bg-blue-600 text-white text-sm font-bold px-5 py-2 rounded-lg transition">
                    Buscar
                </button>
                @if($busqueda)
                    <a href="{{ route('gestion.ver_usuario_especifico') }}"
                       class="text-sm text-gray-400 hover:text-red-500 font-bold px-2 transition">
                        Limpiar
                    </a>
                @endif
            </form>
        </div>
    </main>
</x-app-layout>