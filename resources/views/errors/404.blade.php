<x-app-layout>
    <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-[#c1eceb]">
        <div class="w-full sm:max-w-md mt-6 px-6 py-8 bg-[#cef1f0] shadow-xl overflow-hidden sm:rounded-2xl text-center">
            <div class="mb-8">
                <h1 class="text-9xl font-bold text-[#1f2937] opacity-10">404</h1> 
                <h2 class="text-3xl font-extrabold text-gray-500 mt-1">¡Ups! Página no encontrada</h2>
            </div>
            <div class="flex justify-center mb-8">
                <div class="p-4 bg-[#EAFAF7] rounded-full">
                    <svg class="w-16 h-16 text-[#97d8d6]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
            <p class="mb-8 text-gray-600">
                La página que estás buscando no existe o ha sido movida a otra sección.
            </p>
            <div class="flex flex-col space-y-3">
                <a href="{{ route('dashboard') }}" class="inline-flex justify-center items-center px-6 py-3 bg-[#3baaa6] border border-transparent rounded-xl font-semibold text-white hover:bg-[#2ECC71] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition duration-150 ease-in-out shadow-lg">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                    Volver al Inicio
                </a>             
            </div>
        </div>
        <div class="mt-8 text-gray-400 text-sm">
            &copy; {{ date('Y') }} {{ config('app.name') }}. Todos los derechos reservados.
        </div>
    </div>
</x-app-layout>
