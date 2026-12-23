<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-forest border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-forest/90 focus:bg-forest/90 active:bg-forest focus:outline-none focus:ring-2 focus:ring-sage focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
