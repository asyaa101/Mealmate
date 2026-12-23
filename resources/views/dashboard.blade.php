@php $rp = fn ($v) => 'Rp'.number_format($v, 0, ',', '.'); $meals = \App\Services\MealPlanGenerator::MEALS; @endphp
<x-page title="Dashboard">
    <h2 class="text-2xl font-semibold text-forest">Halo, {{ auth()->user()->name }}!</h2>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <div class="card"><h3>Jadwal makan hari ini</h3>
            @forelse ($today as $i)<p>{{ $meals[$i->meal_type] }}: <a class="link" href="{{ route('recipes.show', $i->recipe) }}">{{ $i->recipe->title }}</a></p>
            @empty<p>Belum ada menu.</p>@endforelse
            <a class="btn-outline mt-3" href="{{ route('planner') }}">Buka Meal Planner</a></div>
        <div class="card"><h3>Stok bahan</h3>
            <p>{{ $pantry->count() }} bahan · {{ $pantry->filter->isLow()->count() }} menipis · {{ $pantry->filter->isExpired()->count() }} kedaluwarsa</p>
            @foreach ($pantry->filter->isExpiring() as $p)<p><span class="badge-warn">Hampir kedaluwarsa</span> {{ $p->ingredient->name }} ({{ $p->expires_at->format('d/m') }})</p>@endforeach
            <a class="btn-outline mt-3" href="{{ route('pantry.index') }}">Buka Dapur Saya</a></div>
        <div class="card"><h3>Daftar belanja</h3>
            <p>{{ $list ? "$list->name: $list->checked_count dari $list->items_count barang dicentang" : 'Tidak ada daftar aktif.' }}</p>
            <a class="btn-outline mt-3" href="{{ $list ? route('shopping.show', $list->id) : route('shopping.index') }}">Buka belanja</a></div>
        <div class="card"><h3>Budget</h3>
            @if ($budget)<p>Anggaran {{ $rp($budget->amount) }}<br>Estimasi menu {{ $rp($spent) }}<br><b class="{{ $spent > $budget->amount ? 'text-red-700' : '' }}">Sisa {{ $rp($budget->amount - $spent) }}</b></p>
            @else<p>Belum ada anggaran aktif.</p>@endif
            <a class="btn-outline mt-3" href="{{ route('budget') }}">Atur budget</a></div>
        <div class="card"><h3>Kalori hari ini</h3>
            <p>{{ round($eaten) }} kkal{{ $need ? " dari kebutuhan ±$need kkal" : '' }}</p>
            <a class="btn-outline mt-3" href="{{ route('nutrition') }}">Catat makanan</a></div>
    </div>
    <h3 class="text-lg font-semibold text-forest">Rekomendasi hari ini</h3>
    <div class="grid-cards">@foreach ($suggestions as $r)<x-recipe-card :recipe="$r" />@endforeach</div>
</x-page>
