@php
    $rows = old('items', $recipe->exists ? $recipe->items->map->only(['ingredient_id', 'quantity', 'unit_id', 'is_optional'])->values()->all() : []);
    $rows = array_values($rows); $rows[] = [];
    $chosen = old('categories', $recipe->exists ? $recipe->categories->pluck('id')->all() : []);
@endphp
<x-page :title="$recipe->exists ? 'Ubah resep: '.$recipe->title : 'Tambah resep'">
    @include('admin.menu')
    @if ($info)<p class="card">Gizi per porsi (dihitung dari bahan): {{ round($info['kcal']) }} kkal, protein {{ $info['protein'] }} g. Biaya ±Rp{{ number_format($info['cost'], 0, ',', '.') }}.</p>@endif
    <form method="POST" enctype="multipart/form-data" action="{{ $recipe->exists ? route('admin.recipes.update', $recipe->id) : route('admin.recipes.store') }}" class="space-y-4">
        @csrf @if ($recipe->exists) @method('PUT') @endif
        <div class="card row">
            <label class="lbl grow">Judul<input class="field" name="title" value="{{ old('title', $recipe->title) }}" required></label>
            <label class="lbl">Persiapan (menit)<input class="field w-28" type="number" name="prep_minutes" value="{{ old('prep_minutes', $recipe->prep_minutes) }}" required></label>
            <label class="lbl">Memasak (menit)<input class="field w-28" type="number" name="cook_minutes" value="{{ old('cook_minutes', $recipe->cook_minutes) }}" required></label>
            <label class="lbl">Porsi<input class="field w-20" type="number" name="base_servings" value="{{ old('base_servings', $recipe->base_servings) }}" required></label>
            <label class="lbl">Kesulitan<select class="field" name="difficulty">@foreach (['Mudah', 'Sedang', 'Sulit'] as $d)<option @selected(old('difficulty', $recipe->difficulty) === $d)>{{ $d }}</option>@endforeach</select></label>
            <label class="lbl w-full">Deskripsi<textarea class="field" name="description">{{ old('description', $recipe->description) }}</textarea></label>
            <label class="lbl">Foto (maks. 2 MB)<input type="file" name="photo" accept="image/*"></label>
            <label class="lbl grow">Sumber foto<input class="field" name="photo_credit" value="{{ old('photo_credit', $recipe->photo_credit) }}"></label>
            <fieldset class="w-full flex flex-wrap gap-3 text-sm">@foreach ($categories as $c)<label><input type="checkbox" name="categories[]" value="{{ $c->id }}" @checked(in_array($c->id, $chosen))> {{ $c->name }}</label>@endforeach</fieldset>
        </div>
        <div class="card" x-data="{ next: {{ count($rows) }} }"><h3>Bahan dan takaran</h3>
            <div x-ref="list">
                @foreach ($rows as $n => $row)
                    <div class="row mb-2" data-row>
                        <select class="field" name="items[{{ $n }}][ingredient_id]" aria-label="Bahan"><x-options :items="$ingredients" :selected="$row['ingredient_id'] ?? null" empty="(kosong)" /></select>
                        <input class="field w-24" type="number" step="any" name="items[{{ $n }}][quantity]" value="{{ isset($row['quantity']) && $row['quantity'] !== '' ? (float) $row['quantity'] : '' }}" placeholder="Jumlah">
                        <select class="field" name="items[{{ $n }}][unit_id]" aria-label="Satuan"><x-options :items="$units" :selected="$row['unit_id'] ?? null" /></select>
                        <label class="text-sm"><input type="checkbox" name="items[{{ $n }}][is_optional]" value="1" @checked(! empty($row['is_optional']))> Opsional</label>
                    </div>
                @endforeach
            </div>
            <button type="button" class="btn-outline" @click="let row = $refs.list.lastElementChild.cloneNode(true); row.querySelectorAll('[name]').forEach(e => { e.name = e.name.replace(/\[\d+\]/, '[' + next + ']'); if (e.type === 'checkbox') e.checked = false; else e.value = e.tagName === 'SELECT' ? e.options[0].value : '' }); $refs.list.appendChild(row); next++">Tambah baris</button>
        </div>
        <div class="card space-y-3">
            <label class="lbl">Langkah memasak (satu langkah per baris)<textarea class="field" rows="6" name="steps" required>{{ old('steps', $recipe->exists ? $recipe->steps->pluck('instruction')->implode("\n") : '') }}</textarea></label>
            <label class="lbl">Tips<input class="field" name="tips" value="{{ old('tips', $recipe->tips) }}"></label>
            <button class="btn">Simpan resep</button>
        </div>
    </form>
</x-page>
