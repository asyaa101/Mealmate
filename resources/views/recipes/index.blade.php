<x-page title="Jelajah Resep">
    <form class="card row">
        <label class="lbl">Cari nama<input class="field" name="q" value="{{ $f['q'] ?? '' }}"></label>
        <label class="lbl">Kategori<select class="field" name="kategori"><option value="">Semua</option>
            @foreach ($categories as $c)<option value="{{ $c->slug }}" @selected(($f['kategori'] ?? '') === $c->slug)>{{ $c->name }}</option>@endforeach</select></label>
        <label class="lbl">Waktu<select class="field" name="waktu"><option value="">Semua</option>
            @foreach ([15, 30, 45, 60] as $m)<option value="{{ $m }}" @selected(($f['waktu'] ?? '') == $m)>≤ {{ $m }} menit</option>@endforeach</select></label>
        <label class="lbl">Kesulitan<select class="field" name="kesulitan"><option value="">Semua</option>
            @foreach (['Mudah', 'Sedang', 'Sulit'] as $d)<option @selected(($f['kesulitan'] ?? '') === $d)>{{ $d }}</option>@endforeach</select></label>
        <label class="lbl">Harga/porsi maks.<input class="field w-32" type="number" name="harga" value="{{ $f['harga'] ?? '' }}"></label>
        <label class="lbl">Kalori maks.<input class="field w-28" type="number" name="kalori" value="{{ $f['kalori'] ?? '' }}"></label>
        <button class="btn">Terapkan</button><a class="link" href="{{ route('recipes.index') }}">Reset</a>
    </form>
    <div class="grid-cards">
        @forelse ($recipes as $x)<x-recipe-card :recipe="$x['recipe']" :info="$x['info']" />@empty<p>Tidak ada resep yang cocok.</p>@endforelse
    </div>
    {{ $recipes->links() }}
    <p class="text-xs text-gray-500">Biaya dan gizi adalah estimasi, bukan harga pasar real-time.</p>
</x-page>
