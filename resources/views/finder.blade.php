<x-page title="Cari Resep dari Bahan">
    <form class="card space-y-4">
        <label class="lbl">Ketik bahan (pisahkan dengan koma)<input class="field" name="ketik" value="{{ $f['ketik'] ?? '' }}" placeholder="telur, ayam, wortel"></label>
        @if ($unknown)<p class="badge-warn">Tidak dikenal: {{ implode(', ', $unknown) }}</p>@endif
        <details @if (! empty($f['bahan'])) open @endif><summary class="cursor-pointer font-medium">Pilih dari daftar</summary>
            @foreach ($groups as $category => $list)
                <p class="font-semibold text-forest mt-3">{{ $category }}</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($list as $i)<label class="badge !text-sm !px-3 !py-1"><input type="checkbox" name="bahan[]" value="{{ $i->id }}" @checked(in_array($i->id, $f['bahan'] ?? []))> {{ $i->name }}</label>@endforeach
                </div>
            @endforeach
        </details>
        <label class="block text-sm"><input type="checkbox" name="pantry" value="1" @checked($f['pantry'] ?? false)> Pakai stok Dapur Saya</label>
        <div class="row">
            <label class="lbl">Urutkan<select class="field" name="urut">
                @foreach (['match' => 'Kecocokan tertinggi', 'fewest' => 'Bahan tambahan paling sedikit', 'expiring' => 'Prioritaskan yang hampir kedaluwarsa'] as $k => $v)<option value="{{ $k }}" @selected(($f['urut'] ?? '') === $k)>{{ $v }}</option>@endforeach
            </select></label>
            <button class="btn">Cari resep</button>
        </div>
        <p class="text-xs text-gray-500">Garam, gula, minyak, dan air dianggap bumbu dasar dan tidak dihitung.</p>
    </form>
    @if ($results !== null)
        <div class="grid-cards">
            @forelse ($results as $r)
                <x-recipe-card :recipe="$r['recipe']">
                    <p class="mt-1"><span class="badge">{{ $r['percent'] }}% cocok</span></p>
                    <p class="text-green-800">Ada: {{ implode(', ', $r['have']) }}</p>
                    <p class="text-amber-800">{{ $r['missing'] ? 'Kurang: '.implode(', ', $r['missing']) : 'Bahan lengkap' }}</p>
                </x-recipe-card>
            @empty<p>Belum ada resep yang cocok.</p>@endforelse
        </div>
    @endif
</x-page>
