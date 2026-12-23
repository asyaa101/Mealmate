@php $rp = fn ($v) => 'Rp'.number_format($v, 0, ',', '.'); @endphp
<x-page :title="$list->name">
    <div class="card row">
        <p>Total estimasi: <b>{{ $rp($list->items->sum('estimated_price')) }}</b></p>
        <p>{{ $list->items->whereNull('estimated_price')->count() }} barang tanpa harga</p>
        @if ($list->status !== 'selesai')
            <form method="POST" action="{{ route('shopping.complete', $list->id) }}" class="ml-auto" data-confirm="Selesaikan belanja? Barang yang dicentang masuk ke stok dapur.">@csrf<button class="btn">Selesaikan belanja</button></form>
        @else<span class="badge ml-auto">Selesai {{ $list->completed_at->format('d/m/Y H:i') }}</span>@endif
    </div>
    @forelse ($groups as $category => $items)
        <div class="card"><h3>{{ $category }}</h3>
            @foreach ($items as $i)
                <div class="row border-t border-beige py-2">
                    <form method="POST" action="{{ route('shopping.items.update', [$list->id, $i->id]) }}">@csrf @method('PUT')
                        <button name="toggle" value="1" class="w-7 h-7 rounded border border-forest {{ $i->is_checked ? 'bg-forest text-white' : '' }}" aria-label="Tandai sudah dibeli">{{ $i->is_checked ? '✓' : '' }}</button>
                    </form>
                    <p class="w-44 {{ $i->is_checked ? 'line-through text-gray-500' : '' }}">{{ $i->ingredient->name ?? $i->custom_name }}</p>
                    <form method="POST" action="{{ route('shopping.items.update', [$list->id, $i->id]) }}" class="row">@csrf @method('PUT')
                        <input class="field w-24" type="number" step="any" name="quantity" value="{{ (float) $i->quantity }}" aria-label="Jumlah">
                        <select class="field" name="unit_id" aria-label="Satuan"><x-options :items="$units" :selected="$i->unit_id" /></select>
                        <input class="field w-28" type="number" name="estimated_price" value="{{ $i->estimated_price }}" placeholder="Harga Rp" aria-label="Estimasi harga">
                        <button class="btn-outline">Simpan</button>
                    </form>
                    <x-del :action="route('shopping.items.destroy', [$list->id, $i->id])" />
                </div>
            @endforeach
        </div>
    @empty<div class="card">Tidak ada yang perlu dibeli: stok dapur sudah cukup.</div>@endforelse
    <form method="POST" action="{{ route('shopping.items.store', $list->id) }}" class="card row">@csrf
        <label class="lbl">Tambah barang<input class="field" name="name" list="bahan" required></label>
        <datalist id="bahan">@foreach ($ingredients as $i)<option value="{{ $i->name }}">@endforeach</datalist>
        <label class="lbl">Jumlah<input class="field w-24" type="number" step="any" name="quantity" value="1" required></label>
        <label class="lbl">Satuan<select class="field" name="unit_id"><x-options :items="$units" /></select></label>
        <label class="lbl">Kategori<select class="field" name="category">@foreach (\App\Http\Controllers\ShoppingController::CATEGORIES as $c)<option>{{ $c }}</option>@endforeach</select></label>
        <button class="btn">Tambah</button>
    </form>
</x-page>
