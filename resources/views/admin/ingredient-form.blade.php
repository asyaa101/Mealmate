<x-page :title="$ingredient->exists ? 'Ubah bahan: '.$ingredient->name : 'Tambah bahan'">
    @include('admin.menu')
    <form method="POST" action="{{ $ingredient->exists ? route('admin.ingredients.update', $ingredient) : route('admin.ingredients.store') }}" class="card row">
        @csrf @if ($ingredient->exists) @method('PUT') @endif
        <label class="lbl">Nama<input class="field" name="name" value="{{ old('name', $ingredient->name) }}" required></label>
        <label class="lbl">Kategori<select class="field" name="category">@foreach (\App\Http\Controllers\ShoppingController::CATEGORIES as $c)<option @selected(old('category', $ingredient->category) === $c)>{{ $c }}</option>@endforeach</select></label>
        <label class="lbl">Satuan utama<select class="field" name="unit_id"><x-options :items="$units" :selected="old('unit_id', $ingredient->unit_id)" /></select></label>
        <label class="lbl">Gram per satuan buah<input class="field w-28" type="number" step="any" name="grams_per_piece" value="{{ old('grams_per_piece', $ingredient->grams_per_piece) }}"></label>
        <label class="lbl">Asal<select class="field" name="animal"><option value="">Nabati/lainnya</option>@foreach (['daging' => 'Daging/ikan', 'hewani' => 'Telur/susu'] as $k => $v)<option value="{{ $k }}" @selected(old('animal', $ingredient->animal) === $k)>{{ $v }}</option>@endforeach</select></label>
        <label class="text-sm"><input type="checkbox" name="is_basic" value="1" @checked(old('is_basic', $ingredient->is_basic))> Bumbu dasar</label>
        <p class="w-full font-semibold">Gizi per 100 g</p>
        @foreach (['kcal' => 'Kalori', 'protein' => 'Protein', 'carbs' => 'Karbohidrat', 'fat' => 'Lemak', 'fiber' => 'Serat'] as $k => $v)
            <label class="lbl">{{ $v }}<input class="field w-24" type="number" step="any" name="{{ $k }}" value="{{ old($k, $ingredient->$k) }}" required></label>
        @endforeach
        <label class="lbl grow">Sumber data gizi (wajib)<input class="field" name="nutrition_source" value="{{ old('nutrition_source', $ingredient->nutrition_source) }}" required></label>
        <button class="btn">Simpan bahan</button>
    </form>
    @if ($ingredient->exists)
        <x-del :action="route('admin.ingredients.destroy', $ingredient)" label="Hapus bahan" />
        <div class="card space-y-3"><h3>Harga referensi (yang terbaru dipakai)</h3>
            <form method="POST" action="{{ route('admin.prices.store', $ingredient) }}" class="row">@csrf
                <label class="lbl">Harga (Rp)<input class="field" type="number" name="price" required></label>
                <label class="lbl">Untuk<input class="field w-24" type="number" step="any" name="quantity" value="1" required></label>
                <label class="lbl">Satuan<select class="field" name="unit_id"><x-options :items="$units" :selected="$units->firstWhere('name', 'kg')?->id" /></select></label>
                <label class="lbl">Tanggal<input class="field" type="date" name="effective_date" value="{{ today()->toDateString() }}"></label>
                <label class="lbl">Catatan<input class="field" name="note"></label>
                <button class="btn">Tambah harga</button>
            </form>
            @foreach ($prices as $p)<p>Rp{{ number_format($p->price, 0, ',', '.') }} / {{ (float) $p->quantity }} {{ $p->unit?->name }} · {{ $p->effective_date->format('d/m/Y') }} {{ $p->note }} <x-del :action="route('admin.prices.destroy', $p)" /></p>@endforeach
        </div>
    @endif
</x-page>
