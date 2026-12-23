<div class="flex flex-wrap gap-2">
    @foreach (['admin.dashboard' => 'Ringkasan', 'admin.recipes' => 'Resep', 'admin.categories' => 'Kategori', 'admin.ingredients' => 'Bahan, Gizi & Harga', 'admin.users' => 'Pengguna', 'admin.reviews' => 'Ulasan'] as $route => $label)
        <a href="{{ route($route) }}" class="{{ request()->routeIs($route) ? 'btn' : 'btn-outline' }}">{{ $label }}</a>
    @endforeach
</div>
