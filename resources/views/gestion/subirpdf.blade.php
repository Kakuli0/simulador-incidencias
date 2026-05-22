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

                    @if(isset($pdfs) && $pdfs->count())
                        <div class="overflow-x-auto">
                            <table id="tablaPDFs" class="min-w-full divide-y divide-[#E7EAF0] dark:divide-gray-700 opacity-0 transition-opacity duration-300">
                                <thead>
                                    <tr>
                                        <th class="px-6 py-4 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Nombre</th>
                                        <th class="px-6 py-4 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Contenido</th>
                                        <th class="px-6 py-4 text-left text-[13px] font-[600] text-[#64748B] uppercase tracking-[.5px] border-b border-[#E7EAF0]">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E7EAF0] dark:divide-gray-700 bg-white dark:bg-gray-800">
                                    @foreach($pdfs as $pdf)
                                        <tr class="hover:bg-[#F5F6F8] dark:hover:bg-gray-900/30 transition-colors">
                                            <td class="px-6 py-5 align-top">
                                                <span class="text-[15px] font-[700] text-[#1E293B] dark:text-gray-200">{{ $pdf->nombre }}</span>
                                            </td>
                                            <td class="px-6 py-5 align-top">
                                                <span class="text-[14px] font-[500] text-[#64748B] dark:text-gray-400">{{ \Illuminate\Support\Str::limit($pdf->contenido, 120) }}</span>
                                            </td>
                                            <td class="px-6 py-5 align-top">
                                                <div class="flex gap-3">
                                                    <button type="button" onclick='editPdf({!! json_encode(['id' => $pdf->id, 'nombre' => $pdf->nombre]) !!})' class="text-[#2F80FF] hover:text-[#1E40AF] transition-colors" title="Editar">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                                    </button>
                                                    <form action="{{ route('gestion.destroyPDF', $pdf->id) }}" method="POST" class="inline" onsubmit="return confirm('¿Estás seguro de que quieres eliminar este PDF?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-[#EF4444] hover:text-[#DC2626] transition-colors" title="Eliminar">
                                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-gray-500">No hay PDFs guardados aún.</p>
                    @endif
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
