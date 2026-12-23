@php $rp = fn ($v) => 'Rp'.number_format($v, 0, ',', '.'); @endphp
<x-page title="Budget Planner">
    <form method="POST" action="{{ route('budget.store') }}" class="card row">@csrf
        <label class="lbl">Periode<select class="field" name="period"><option value="harian">Harian</option><option value="mingguan" selected>Mingguan</option><option value="bulanan">Bulanan</option></select></label>
        <label class="lbl">Jumlah anggaran (Rp)<input class="field" type="number" name="amount" min="1000" required></label>
        <label class="lbl">Mulai<input class="field" type="date" name="start_date" value="{{ today()->toDateString() }}" required></label>
        <button class="btn">Simpan anggaran</button>
        <p class="text-sm">Dihitung untuk {{ $family }} orang. <a class="link" href="{{ route('preferences.edit') }}">Ubah</a></p>
    </form>
    @foreach ($budgets as $b)
        <div class="card space-y-2"><h3>{{ ucfirst($b['plan']->period) }} · {{ $b['plan']->start_date->format('d/m') }} – {{ $b['plan']->end_date->format('d/m/Y') }}</h3>
            <p>Anggaran {{ $rp($b['plan']->amount) }} · Estimasi menu {{ $rp($b['cost']) }} · <b class="{{ $b['remaining'] < 0 ? 'text-red-700' : 'text-green-800' }}">Sisa {{ $rp($b['remaining']) }}</b></p>
            <div class="h-3 bg-beige rounded-full overflow-hidden"><div class="h-full {{ $b['remaining'] < 0 ? 'bg-red-500' : 'bg-sage' }}" style="width: {{ min(100, $b['cost'] / $b['plan']->amount * 100) }}%"></div></div>
            @if ($b['remaining'] < 0)<p class="badge-bad">Melebihi anggaran. Ganti dengan resep ekonomis di bawah.</p>@endif
            <div class="row">
                <form method="POST" action="{{ route('budget.generate', $b['plan']->id) }}" data-confirm="Menu pada periode ini akan diganti. Lanjutkan?">@csrf<button class="btn">Buat menu sesuai anggaran</button></form>
                <a class="btn-outline" href="{{ route('planner', ['tampilan' => $b['plan']->period, 'mulai' => $b['plan']->start_date->toDateString()]) }}">Lihat menu</a>
                <form method="POST" action="{{ route('budget.update', $b['plan']->id) }}" class="row">@csrf @method('PUT')<input class="field w-32" type="number" name="amount" value="{{ $b['plan']->amount }}" aria-label="Ubah anggaran"><button class="btn-outline">Ubah</button></form>
                <x-del :action="route('budget.destroy', $b['plan']->id)" />
            </div>
        </div>
    @endforeach
    @if ($budgets->isNotEmpty())
        <div class="card"><h3>Perbandingan anggaran dan estimasi</h3>
            <canvas height="90" data-chart="{{ json_encode(['type' => 'bar', 'data' => ['labels' => $budgets->map(fn ($b) => $b['plan']->start_date->format('d/m').' '.$b['plan']->period)->all(), 'datasets' => [['label' => 'Anggaran', 'data' => $budgets->map(fn ($b) => $b['plan']->amount)->all(), 'backgroundColor' => '#9CAF88'], ['label' => 'Estimasi', 'data' => $budgets->map(fn ($b) => round($b['cost']))->all(), 'backgroundColor' => '#2F4A38']]]]) }}"></canvas>
        </div>
    @endif
    @if ($perMeal)
        <h3 class="font-semibold text-forest">Resep yang muat (jatah ±{{ $rp($perMeal) }} per kali makan)</h3>
        <div class="grid-cards">@forelse ($affordable as $r)<x-recipe-card :recipe="$r['recipe']"><p>{{ $rp($r['cost']) }} untuk {{ $family }} orang</p></x-recipe-card>@empty<p>Anggaran terlalu kecil untuk semua resep. Lihat yang paling ekonomis.</p>@endforelse</div>
    @endif
    <h3 class="font-semibold text-forest">Resep paling ekonomis</h3>
    <div class="grid-cards">@foreach ($cheapest as $r)<x-recipe-card :recipe="$r['recipe']"><p>{{ $rp($r['cost']) }} untuk {{ $family }} orang</p></x-recipe-card>@endforeach</div>
    <div class="card space-y-3"><h3>Harga menurut Anda</h3>
        <p class="text-sm">Harga bawaan hanyalah perkiraan, bukan harga pasar real-time. Isi harga di tempat Anda.</p>
        <form method="POST" action="{{ route('budget.price') }}" class="row">@csrf
            <label class="lbl">Bahan<select class="field" name="ingredient_id"><x-options :items="$ingredients" /></select></label>
            <label class="lbl">Harga (Rp)<input class="field w-32" type="number" name="price" required></label>
            <label class="lbl">Untuk<input class="field w-24" type="number" step="any" name="quantity" value="1" required></label>
            <label class="lbl">Satuan<select class="field" name="unit_id"><x-options :items="$units" :selected="$units->firstWhere('name', 'kg')?->id" /></select></label>
            <button class="btn">Simpan harga</button>
        </form>
        @foreach ($prices as $p)<p>{{ $p->ingredient->name }}: {{ $rp($p->price) }} / {{ (float) $p->quantity }} {{ $p->unit?->name }} <x-del :action="route('budget.price.destroy', $p->id)" /></p>@endforeach
    </div>
</x-page>
