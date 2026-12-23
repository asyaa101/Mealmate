@php
    $menu = [['recipes.index', 'recipes.*', 'book-open', 'Jelajah Resep']];
    if (auth()->check()) {
        $menu = [
            ['dashboard', 'dashboard', 'layout-dashboard', 'Dashboard'], $menu[0],
            ['finder', 'finder', 'search', 'Cari dari Bahan'],
            ['planner', 'planner', 'calendar-days', 'Meal Planner'],
            ['shopping.index', 'shopping.*', 'shopping-cart', 'Daftar Belanja'],
            ['budget', 'budget', 'wallet', 'Budget'],
            ['pantry.index', 'pantry.*', 'package', 'Dapur Saya'],
            ['collection', 'collection', 'heart', 'Koleksi Saya'],
            ['nutrition', 'nutrition', 'activity', 'Nutrisi'],
            ['profile.edit', 'profile.*', 'user', 'Profil'],
        ];
        if (auth()->user()->isAdmin()) $menu[] = ['admin.dashboard', 'admin.*', 'shield', 'Admin'];
    }
@endphp
<div x-data="{ open: false }">
    <div class="lg:hidden flex items-center justify-between bg-forest text-white px-4 py-3">
        <a href="/" class="text-xl font-bold">MealMate</a>
        <button type="button" @click="open = !open" class="border border-white/50 rounded-lg px-3 py-1">Menu</button>
    </div>
    <nav :class="open ? 'block' : 'hidden'" class="hidden lg:!block bg-forest text-white lg:fixed lg:inset-y-0 lg:left-0 lg:w-60 overflow-y-auto p-3">
        <a href="/" class="hidden lg:block text-2xl font-bold px-3 py-4">MealMate</a>
        @foreach ($menu as [$route, $active, $icon, $label])
            <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs($active) ? 'bg-sage text-forest font-semibold' : 'hover:bg-white/10' }}">
                <i data-lucide="{{ $icon }}" class="w-4 h-4"></i>{{ $label }}
            </a>
        @endforeach
        <div class="border-t border-white/20 mt-3 pt-3 px-3">
            @auth
                <p class="text-sm mb-2">{{ auth()->user()->name }}</p>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="underline text-sm">Keluar</button></form>
            @else
                <a href="{{ route('login') }}" class="underline mr-4">Masuk</a><a href="{{ route('register') }}" class="underline">Daftar</a>
            @endauth
        </div>
    </nav>
</div>
