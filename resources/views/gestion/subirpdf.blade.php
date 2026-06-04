<x-app-layout>
    <div class="py-8 bg-[#d5f0ef] dark:bg-gray-900 min-h-screen">
        <div class="max-w-8xl mx-auto px-4 sm:px-6 lg:px-8 xl:px-10">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm rounded-[32px] border border-[#CBD5E1] dark:border-gray-700">
                <div class="p-8 lg:p-10 text-gray-900 dark:text-gray-100">
                    <h2 id="form-title" class="text-3xl font-bold mb-3 text-[#08B1A9]">Subir PDF para Procesar Texto</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-8">Selecciona un archivo PDF y guarda su contenido para su procesamiento.</p>

                    @if (session('success'))
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl mb-4" role="alert">
                            <span class="block sm:inline">{{ session('success') }}</span>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl mb-4" role="alert">
                            <span class="block sm:inline">{{ session('error') }}</span>
                        </div>
                    @endif

                    <form id="pdf-form" action="{{ route('gestion.storePDF') }}" method="POST" enctype="multipart/form-data" class="max-w-2xl mx-auto bg-[#F8FAFC] dark:bg-gray-900 p-8 rounded-[28px] border border-[#E2E8F0] dark:border-gray-700 shadow-sm">
                        @csrf
                        <div id="method-field"></div>
                        <div class="mb-6">
                            <label for="nombrePDF" class="block text-sm font-medium text-gray-700 mb-2">Nombre del PDF:</label>
                            <input type="text" name="nombrePDF" id="nombrePDF" 
                                value="{{ old('nombrePDF') }}"
                                class="w-full rounded-lg border-gray-300 focus:border-[#08B1A9] focus:ring-[#08B1A9] shadow-sm text-gray-600" 
                                required>
                            @error('nombrePDF')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="mb-6">
                            <label for="pdf_file" class="block text-sm font-medium text-gray-700 mb-2">Selecciona el archivo PDF</label>
                            <input type="file" name="pdf_file" id="pdf_file" accept=".pdf" 
                                class="block w-full text-sm text-gray-500
                                file:mr-4 file:py-2 file:px-4
                                file:rounded-full file:border-0
                                file:text-sm file:font-semibold
                                file:bg-[#08B1A9] file:text-white
                                hover:file:bg-[#068e88] transition-colors
                                cursor:pointer">
                            @error('pdf_file')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-center justify-center gap-4">
                            <button type="submit" 
                                id="submit-button"
                                class="bg-[#08B1A9] hover:bg-[#068e88] text-white font-bold py-3 px-10 rounded-lg transition-all duration-300 transform hover:scale-105 shadow-md">
                                Guardar Contenido
                            </button>
                            <button type="button" id="cancel-button" class="hidden bg-white text-[#334155] border border-[#CFD8E3] px-6 py-3 rounded-lg hover:bg-[#F8FAFC] transition-all">
                                Cancelar edición
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="mt-10 bg-white dark:bg-gray-800 rounded-[32px] border border-[#CBD5E1] dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h3 class="text-xl font-bold text-gray-900 dark:text-gray-100">PDFs Guardados</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Lista de PDFs almacenados en la base de datos.</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <div class="mb-6 grid gap-4 lg:grid-cols-2">
                            <div>
                                <label for="tablaPDFsFilter" class="block text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] mb-2">Buscar PDFs</label>
                                <input id="tablaPDFsFilter" type="search" value="{{ request('filter', request('search.value')) }}" placeholder="Buscar por nombre o contenido..." class="w-full border border-[#E7EAF0] dark:border-gray-700 dark:bg-gray-900 text-[#1E293B] dark:text-gray-200 rounded-[14px] px-4 py-3 text-[14px] focus:ring-2 focus:ring-[#2F80FF] outline-none transition-all">
                            </div>
                            <div class="flex items-end">
                                <button id="tablaPDFsClearFilters" type="button" class="w-full inline-flex justify-center rounded-[14px] border border-[#E7EAF0] bg-white dark:bg-gray-900 text-[#1E293B] dark:text-gray-200 px-4 py-3 text-[14px] font-[600] hover:border-[#2F80FF] hover:text-[#2F80FF] transition-all">Limpiar filtro</button>
                            </div>
                        </div>
                        <table id="tablaPDFs" class="min-w-full divide-y divide-[#E7EAF0] dark:divide-gray-700 opacity-0 transition-opacity duration-300">
                            <thead>
                                <tr>
                                    <th class="px-6 py-4 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Nombre</th>
                                    <th class="px-6 py-4 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Contenido</th>
                                    <th class="px-6 py-4 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E7EAF0] dark:divide-gray-700 bg-white dark:bg-gray-800">
                                <!-- DataTables server-side inyectará las filas aquí -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    

    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.8/css/dataTables.dataTables.min.css">
    <link rel="stylesheet" href="{{ asset('css/datatables.css') }}">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.3.8/js/dataTables.min.js"></script>
    <script src="{{ asset('js/datatables-pdfs.js') }}"></script>
    <script src="{{ asset('js/subir_pdf.js') }}"></script>
</x-app-layout>
