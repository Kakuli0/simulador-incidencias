<x-app-layout>
    <main class="py-8 px-6 space-y-6">

        <!-- Cabecera -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <h1 class="text-2xl font-bold text-gray-800 uppercase tracking-widest">Buscar Usuario</h1>

            <a href="{{ route('gestion.dashboard') }}"
               class="inline-flex items-center gap-2 bg-white border border-gray-200 shadow-sm hover:shadow-md hover:border-gray-300 text-gray-600 hover:text-gray-900 text-xs font-bold uppercase tracking-widest px-4 py-2 rounded-xl transition-all duration-200">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l9-9 9 9M5 10v9a1 1 0 001 1h4v-5h4v5h4a1 1 0 001-1v-9"/>
                </svg>
                Volver al Dashboard
            </a>
        </div>

        <!-- Buscador -->
        <form action="{{ route('gestion.ver_usuario_especifico') }}" method="GET"
              class="flex items-center gap-2 flex-wrap">
            <input
                type="text"
                name="nombre"
                value="{{ $busqueda }}"
                placeholder="Nombre exacto del usuario..."
                class="border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400 w-72"
                autofocus
            >
            <button type="submit"
                    class="bg-blue-500 hover:bg-blue-600 text-white text-sm font-bold px-5 py-2 rounded-lg transition">
                Buscar
            </button>
            @if($busqueda) <!-- Si hay busqueda muestra boton limpiar -->
                <a href="{{ route('gestion.ver_usuario_especifico') }}"
                   class="text-sm text-gray-400 hover:text-red-500 font-bold px-2 transition">Limpiar</a>
            @endif
        </form>

        @if($busqueda && $usuarios->isEmpty()) <!-- Si hay busqueda y no hay resultados -->
            <div class="bg-white rounded-lg border border-gray-200 p-10 text-center text-gray-400 text-sm italic">
                No se encontró ningún usuario con el nombre exacto <strong>"{{ $busqueda }}"</strong>.
            </div>

        @elseif($usuarios->isEmpty()) <!-- Si no hay busqueda -->
            <div class="bg-white rounded-lg border border-gray-200 p-10 text-center text-gray-400 text-sm italic">
                Introduce el nombre exacto de un usuario para buscarlo.
            </div>

        @else <!-- Si hay resultados -->
            @if($busqueda) <!-- Si hay busqueda muestra cantidad de resultados -->
                <p class="text-sm text-gray-500">
                    {{ $usuarios->count() }} resultado(s) para <strong>"{{ $busqueda }}"</strong>.
                </p>
            @else <!-- Si no hay busqueda muestra cantidad de usuarios -->
                <p class="text-sm text-gray-500">
                    Mostrando todos los usuarios (<strong>{{ $usuarios->count() }}</strong>).
                </p>
            @endif

            <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-widest text-gray-400">Nombre</th>
                            <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-widest text-gray-400">Email</th>
                            <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-widest text-gray-400">Rol</th>
                            <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-widest text-gray-400 text-center">Simulacros</th>
                            <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-widest text-gray-400 text-center">Nota Media</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($usuarios as $usuario) <!-- Recorre los usuarios -->
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 font-semibold text-gray-800">{{ $usuario->name }}</td>
                                <td class="px-6 py-4 text-gray-500">{{ $usuario->email }}</td>
                                <td class="px-6 py-4">
                                    @if($usuario->rol === 'admin') <!-- Si es admin -->
                                        <span class="bg-purple-100 text-purple-700 text-[10px] font-bold px-2 py-1 rounded-full uppercase">Admin</span>
                                    @elseif($usuario->rol === 'jefe_tecnico') <!-- Si es jefe técnico -->
                                        <span class="bg-blue-100 text-blue-700 text-[10px] font-bold px-2 py-1 rounded-full uppercase">Jefe Técnico</span>
                                    @else <!-- Si es técnico -->
                                        <span class="bg-green-100 text-green-700 text-[10px] font-bold px-2 py-1 rounded-full uppercase">Técnico</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-center font-bold text-gray-700">{{ $usuario->conversaciones_count }}</td>
                                <td class="px-6 py-4 text-center">
                                    @php $n = round($usuario->conversaciones_avg_nota, 1); @endphp
                                    @if($usuario->conversaciones_count > 0)
                                        <span class="font-bold {{ $n >= 7 ? 'text-green-500' : ($n >= 5 ? 'text-yellow-500' : 'text-red-500') }}">{{ $n }}</span>
                                    @else
                                        <span class="text-gray-300">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </main>
</x-app-layout>