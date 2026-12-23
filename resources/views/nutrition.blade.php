<x-page title="Nutrisi">
    <p class="badge-warn">Informasi nutrisi adalah estimasi dan bukan pengganti konsultasi ahli gizi.</p>
    <form class="card row"><label class="lbl">Tanggal<input class="field" type="date" name="tanggal" value="{{ $date->toDateString() }}"></label><button class="btn">Lihat</button>
        <p class="ml-auto">{{ $need ? "Kebutuhan harian ±$need kkal" : 'Lengkapi data tubuh di Preferensi untuk estimasi kebutuhan kalori.' }} <a class="link" href="{{ route('preferences.edit') }}">Preferensi</a></p></form>
    <div class="grid gap-3 grid-cols-2 md:grid-cols-5">
        @foreach (['kcal' => ['Kalori', 'kkal'], 'protein' => ['Protein', 'g'], 'carbs' => ['Karbohidrat', 'g'], 'fat' => ['Lemak', 'g'], 'fiber' => ['Serat', 'g']] as $k => [$label, $unit])
            <div class="card"><p class="text-sm">{{ $label }}</p><p class="text-2xl font-semibold text-forest">{{ round($totals[$k]) }} <span class="text-sm">{{ $unit }}</span></p></div>
        @endforeach
    </div>
    <div class="card"><h3>Kalori 7 hari</h3>
        <canvas height="90" data-chart="{{ json_encode(['type' => 'bar', 'data' => ['labels' => $labels, 'datasets' => [['label' => 'kkal', 'data' => $series, 'backgroundColor' => '#9CAF88']]]]) }}"></canvas></div>
    <div class="grid gap-4 lg:grid-cols-2">
        <form method="POST" action="{{ route('nutrition.store') }}" class="card row">@csrf<input type="hidden" name="date" value="{{ $date->toDateString() }}">
            <h3 class="w-full">Catat resep yang dimakan</h3>
            <select class="field" name="recipe_id" required aria-label="Resep"><x-options :items="$recipes" label="title" empty="Pilih resep" /></select>
            <label class="lbl">Porsi<input class="field w-20" type="number" step="0.25" name="servings" value="1"></label><button class="btn">Catat</button></form>
        <form method="POST" action="{{ route('nutrition.store') }}" class="card row">@csrf<input type="hidden" name="date" value="{{ $date->toDateString() }}">
            <h3 class="w-full">Catat bahan atau makanan tunggal</h3>
            <select class="field" name="ingredient_id" required aria-label="Bahan"><x-options :items="$ingredients" empty="Pilih bahan" /></select>
            <label class="lbl">Gram<input class="field w-24" type="number" name="grams" required></label><button class="btn">Catat</button></form>
    </div>
    <div class="card"><h3>Catatan {{ $date->format('d/m/Y') }}</h3>
        @forelse ($logs as $l)
            <div class="row border-t border-beige py-2"><p class="w-56">{{ $l->food_name }}</p><p>{{ round($l->kcal) }} kkal</p>
                <form method="POST" action="{{ route('nutrition.update', $l->id) }}" class="row">@csrf @method('PUT')<input class="field w-24" type="number" step="0.25" name="servings" value="{{ (float) $l->servings }}" aria-label="Porsi"><button class="btn-outline">Ubah porsi</button></form>
                <x-del :action="route('nutrition.destroy', $l->id)" /></div>
        @empty<p>Belum ada catatan.</p>@endforelse
    </div>
    <h3 class="font-semibold text-forest">Rekomendasi sesuai pola makan Anda</h3>
    <div class="grid-cards">@foreach ($recommended as $x)<x-recipe-card :recipe="$x['recipe']" :info="$x['info']" />@endforeach</div>
</x-page>
