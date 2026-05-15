<x-app-layout>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <h2 class="text-2xl font-bold mb-6 text-center text-[#08B1A9]">Subir PDF para Procesar Texto</h2>

                    @if (session('success'))
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                            <span class="block sm:inline">{{ session('success') }}</span>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                            <span class="block sm:inline">{{ session('error') }}</span>
                        </div>
                    @endif

                    <form action="{{ route('gestion.guardar_pdf') }}" method="POST" enctype="multipart/form-data" class="max-w-xl mx-auto bg-gray-50 p-8 rounded-lg border border-gray-200">
                        @csrf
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
                                cursor:pointer" required>
                            @error('pdf_file')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-center justify-center">
                            <button type="submit" 
                                class="bg-[#08B1A9] hover:bg-[#068e88] text-white font-bold py-3 px-10 rounded-lg transition-all duration-300 transform hover:scale-105 shadow-md">
                                Guardar Contenido
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
