<x-page title="Dapur Saya">
    <form method="POST" action="{{ route('pantry.store') }}" class="card row">@csrf
        <label class="lbl">Bahan<select class="field" name="ingredient_id" required><x-options :items="$ingredients" empty="Pilih bahan" /></select></label>
        <label class="lbl">Jumlah<input class="field w-24" type="number" step="any" name="quantity" required></label>
        <label class="lbl">Satuan<select class="field" name="unit_id"><x-options :items="$units" /></select></label>
        <label class="lbl">Batas menipis<input class="field w-24" type="number" step="any" name="min_quantity"></label>
        <label class="lbl">Tgl beli<input class="field" type="date" name="purchased_at" value="{{ today()->toDateString() }}"></label>
        <label class="lbl">Kedaluwarsa<input class="field" type="date" name="expires_at"></label>
        <button class="btn">Tambah bahan</button>
    </form>
    <div class="card"><h3>Stok</h3>
        @forelse ($items as $p)
            <div class="border-t border-beige py-2">
                <p><b>{{ $p->ingredient->name }}</b>
                    @if ($p->isExpired())<span class="badge-bad">Kedaluwarsa</span>@elseif ($p->isExpiring())<span class="badge-warn">Hampir kedaluwarsa</span>@endif
                    @if ($p->isLow())<span class="badge-warn">Stok menipis</span>@elseif (! $p->isExpired())<span class="badge">Tersedia</span>@endif</p>
                <div class="row">
                    <form method="POST" action="{{ route('pantry.update', $p->id) }}" class="row">@csrf @method('PUT')
                        <label class="lbl">Jumlah<input class="field w-24" type="number" step="any" name="quantity" value="{{ (float) $p->quantity }}"></label>
                        <label class="lbl">Satuan<select class="field" name="unit_id"><x-options :items="$units" :selected="$p->unit_id" /></select></label>
                        <label class="lbl">Batas<input class="field w-24" type="number" step="any" name="min_quantity" value="{{ $p->min_quantity !== null ? (float) $p->min_quantity : '' }}"></label>
                        <label class="lbl">Tgl beli<input class="field" type="date" name="purchased_at" value="{{ $p->purchased_at?->toDateString() }}"></label>
                        <label class="lbl">Kedaluwarsa<input class="field" type="date" name="expires_at" value="{{ $p->expires_at?->toDateString() }}"></label>
                        <button class="btn-outline">Simpan</button>
                    </form>
                    <x-del :action="route('pantry.destroy', $p->id)" />
                </div>
            </div>
        @empty<p>Dapur masih kosong.</p>@endforelse
    </div>
</x-page>
