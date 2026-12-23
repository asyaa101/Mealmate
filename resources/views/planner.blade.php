@php $rp = fn ($v) => 'Rp'.number_format($v, 0, ',', '.'); $meals = \App\Services\MealPlanGenerator::MEALS; @endphp
<x-page title="Meal Planner">
    <form class="card row">
        <label class="lbl">Tampilan<select class="field" name="tampilan">@foreach (['harian', 'mingguan', 'bulanan'] as $v)<option value="{{ $v }}" @selected($view === $v)>{{ ucfirst($v) }}</option>@endforeach</select></label>
        <label class="lbl">Mulai tanggal<input class="field" type="date" name="mulai" value="{{ $start->toDateString() }}"></label>
        <button class="btn">Tampilkan</button>
        <p class="ml-auto">Estimasi biaya periode ini: <b>{{ $rp($totalCost) }}</b></p>
    </form>
    <details class="card"><summary class="cursor-pointer font-semibold text-forest">Buat menu otomatis</summary>
        <form method="POST" action="{{ route('planner.generate') }}" class="row mt-3">@csrf
            <label class="lbl">Mulai<input class="field" type="date" name="start" value="{{ $start->toDateString() }}" required></label>
            <label class="lbl">Lama<select class="field" name="days"><option value="1">1 hari</option><option value="7" selected>7 hari</option><option value="30">30 hari</option></select></label>
            <label class="lbl">Porsi per makan<input class="field w-24" type="number" name="servings" min="1" max="50" value="{{ $pref->family_size }}"></label>
            <label class="lbl">Budget per hari (Rp)<input class="field w-36" type="number" name="budget" value="{{ $pref->daily_budget }}"></label>
            <label class="lbl">Target kkal/orang/hari<input class="field w-32" type="number" name="kcal" min="1200" max="4000" value="{{ $pref->diet_type === 'low_calorie' ? 1500 : ($pref->calorieNeed() ?? 2000) }}"></label>
            <label class="lbl">Utamakan kategori<select class="field" name="category"><option value="">Bebas</option>@foreach ($categories as $c)<option value="{{ $c->slug }}">{{ $c->name }}</option>@endforeach</select></label>
            <fieldset class="flex gap-3 text-sm">@foreach ($meals as $k => $v)<label><input type="checkbox" name="meals[]" value="{{ $k }}" @checked($k !== 'camilan' || $pref->cook_frequency > 3)> {{ $v }}</label>@endforeach</fieldset>
            <button class="btn">Buat menu</button>
        </form>
        <p class="text-xs text-gray-500 mt-2">Memakai preferensi, alergi, stok dapur, dan budget. Menu lama di tanggal yang sama akan diganti.</p>
    </details>
    @if ($view === 'bulanan')
        <div class="grid grid-cols-5 sm:grid-cols-7 gap-1 text-xs">
            @for ($d = 0; $d < $days; $d++)
                @php $date = $start->copy()->addDays($d); @endphp
                <a href="#h{{ $date->toDateString() }}" class="bg-white border border-beige rounded-lg p-1 min-h-16"><b>{{ $date->format('d/m') }}</b>
                    @foreach ($items->get($date->toDateString(), []) as $i)<span class="block truncate">{{ $i->recipe->title }}</span>@endforeach</a>
            @endfor
        </div>
    @endif
    <div class="grid gap-4 lg:grid-cols-2">
        @for ($d = 0; $d < $days; $d++)
            @php $date = $start->copy()->addDays($d); $day = $items->get($date->toDateString(), collect()); @endphp
            <div class="card" id="h{{ $date->toDateString() }}">
                <h3>{{ $date->translatedFormat('l, d F Y') }}</h3>
                <p class="text-sm mb-2">{{ round($day->sum(fn ($i) => $info[$i->recipe_id]['kcal'])) }} kkal/orang · {{ $rp($day->sum(fn ($i) => $info[$i->recipe_id]['cost'] * $i->servings)) }}</p>
                @foreach ($meals as $key => $label)
                    @php $current = $day->where('meal_type', $key); @endphp
                    <div class="border-t border-beige py-2">
                        <p class="text-sm font-semibold">{{ $label }}</p>
                        @foreach ($current as $i)
                            <div class="row">
                                <form method="POST" action="{{ route('planner.update', $i->id) }}" class="row">@csrf @method('PUT')
                                    <select class="field" name="recipe_id" aria-label="Resep">@if ($i->recipe->trashed())<option value="">{{ $i->recipe->title }} (dihapus)</option>@endif<x-options :items="$recipes" :selected="$i->recipe_id" label="title" /></select>
                                    <input class="field w-20" type="number" name="servings" value="{{ $i->servings }}" min="1" max="50" aria-label="Porsi">
                                    <button class="btn-outline">Ganti</button>
                                </form>
                                <a class="link text-sm" href="{{ route('recipes.show', $i->recipe) }}">Lihat</a>
                                <x-del :action="route('planner.destroy', $i->id)" />
                            </div>
                        @endforeach
                        @if ($current->isEmpty())
                            <form method="POST" action="{{ route('planner.store') }}" class="row">@csrf
                                <input type="hidden" name="date" value="{{ $date->toDateString() }}"><input type="hidden" name="meal_type" value="{{ $key }}">
                                <select class="field" name="recipe_id" required aria-label="Resep"><x-options :items="$recipes" label="title" empty="Pilih resep" /></select>
                                <input class="field w-20" type="number" name="servings" value="{{ $pref->family_size }}" min="1" max="50" aria-label="Porsi">
                                <button class="btn-outline">Tambah</button>
                            </form>
                        @endif
                    </div>
                @endforeach
                <form method="POST" action="{{ route('planner.copy') }}">@csrf<input type="hidden" name="date" value="{{ $date->toDateString() }}"><button class="link text-sm">Salin menu hari sebelumnya</button></form>
            </div>
        @endfor
    </div>
    <form method="POST" action="{{ route('shopping.store') }}" class="card">@csrf
        <input type="hidden" name="from" value="{{ $start->toDateString() }}"><input type="hidden" name="to" value="{{ $start->copy()->addDays($days - 1)->toDateString() }}">
        <button class="btn">Buat daftar belanja dari periode ini</button>
    </form>
</x-page>
