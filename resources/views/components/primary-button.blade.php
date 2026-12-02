<button {{ $attributes->merge(['type' => 'submit', 'class' => 'et-btn-purple inline-flex items-center px-6 py-3 border border-transparent rounded-full font-bold text-xs text-white uppercase tracking-wider focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 transition ease-in-out duration-150 cursor-pointer']) }}>
    {{ $slot }}
</button>
