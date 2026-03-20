<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-6 py-2 bg-[#EAFAF7] hover:bg-[#eafaf7aa] border border-[#19140035] rounded-lg font-semibold text-sm text-[#1b1b18] uppercase tracking-widest focus:outline-none focus:ring-2 focus:ring-[#9febe7] focus:ring-offset-2 transition ease-in-out duration-150 shadow-sm']) }}>
    {{ $slot }}
</button>
