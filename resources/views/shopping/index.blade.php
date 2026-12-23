@php $rp = fn ($v) => 'Rp'.number_format($v, 0, ',', '.'); @endphp
<x-page title="Daftar Belanja">
    <form method="POST" action="{{ route('shopping.store') }}" class="card space-y-3">@csrf
        <h3>Buat daftar baru</h3>
        <div class="row">
            <label class="lbl">Nama (opsional)<input class="field" name="name"></label>
            <label class="lbl">Menu dari tanggal<input class="field" type="date" name="from"></label>
            <label class="lbl">sampai<input class="field" type="date" name="to"></label>
            <label class="lbl">Porsi per resep pilihan<input class="field w-24" type="number" name="servings" value="2" min="1" max="50"></label>
        </div>
        <details><summary class="cursor-pointer">Atau pilih resep</summary><div class="flex flex-wrap gap-2 mt-2">
            @foreach ($recipes as $r)<label class="badge !text-sm"><input type="checkbox" name="recipes[]" value="{{ $r->id }}"> {{ $r->title }}</label>@endforeach
        </div></details>
        <button class="btn">Buat daftar belanja</button>
    </form>
    <div class="card overflow-x-auto"><h3>Daftar & riwayat belanja</h3>
        <table class="tbl"><tr><th>Nama</th><th>Barang</th><th>Estimasi</th><th>Status</th><th></th></tr>
            @forelse ($lists as $l)
                <tr><td><a class="link" href="{{ route('shopping.show', $l->id) }}">{{ $l->name }}</a></td><td>{{ $l->items_count }}</td><td>{{ $rp($l->items_sum_estimated_price) }}</td>
                    <td><span class="badge">{{ $l->status === 'selesai' ? 'Selesai '.$l->completed_at->format('d/m/Y') : 'Aktif' }}</span></td>
                    <td><x-del :action="route('shopping.destroy', $l->id)" /></td></tr>
            @empty<tr><td colspan="5">Belum ada daftar belanja.</td></tr>@endforelse
        </table>{{ $lists->links() }}
    </div>
</x-page>
