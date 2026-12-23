<x-page title="Koleksi Saya">
    <div class="card"><h3>Koleksi</h3>
        <form method="POST" action="{{ route('collection.store') }}" class="row">@csrf<input class="field" name="name" placeholder="Nama koleksi" required><button class="btn">Buat koleksi</button></form>
        @foreach ($collections as $c)
            <div class="row mt-2">
                <form method="POST" action="{{ route('collection.update', $c->id) }}" class="row">@csrf @method('PUT')<input class="field" name="name" value="{{ $c->name }}" aria-label="Nama"><button class="btn-outline">Ganti nama</button></form>
                <span class="text-sm">{{ $c->saved_recipes_count }} resep</span><x-del :action="route('collection.destroy', $c->id)" />
            </div>
        @endforeach
    </div>
    <div class="card"><h3>Resep favorit</h3>
        @forelse ($saved as $s)
            <div class="border-t border-beige py-3">
                <p><a class="link font-semibold" href="{{ $s->recipe->trashed() ? '#' : route('recipes.show', $s->recipe) }}">{{ $s->recipe->title }}</a>
                    @foreach ($s->collections as $c)<span class="badge">{{ $c->name }}</span> @endforeach</p>
                <form method="POST" action="{{ route('saved.update', $s->id) }}" class="row mt-1">@csrf @method('PUT')
                    <input class="field grow" name="personal_note" value="{{ $s->personal_note }}" placeholder="Catatan pribadi">
                    @foreach ($collections as $c)<label class="text-sm"><input type="checkbox" name="collections[]" value="{{ $c->id }}" @checked($s->collections->contains('id', $c->id))> {{ $c->name }}</label>@endforeach
                    <button class="btn-outline">Simpan</button>
                </form>
                <x-del :action="route('saved.destroy', $s->id)" />
            </div>
        @empty<p>Belum ada resep tersimpan. <a class="link" href="{{ route('recipes.index') }}">Jelajahi resep</a></p>@endforelse
    </div>
    <div class="card"><h3>Riwayat memasak</h3>
        <form method="POST" action="{{ route('history.store') }}" class="row">@csrf
            <select class="field" name="recipe_id" required aria-label="Resep"><x-options :items="$recipes" label="title" empty="Pilih resep" /></select>
            <input class="field" type="date" name="cooked_at" value="{{ today()->toDateString() }}" aria-label="Tanggal">
            <label class="lbl">Porsi<input class="field w-20" type="number" name="servings" value="2" min="1"></label>
            <label class="lbl">Rating<select class="field" name="rating"><option value="">-</option>@foreach ([5, 4, 3, 2, 1] as $n)<option>{{ $n }}</option>@endforeach</select></label>
            <input class="field" name="note" placeholder="Catatan hasil">
            <label class="text-sm"><input type="checkbox" name="use_stock" value="1"> Kurangi stok</label>
            <button class="btn">Catat</button>
        </form>
        @foreach ($history as $h)
            <div class="row border-t border-beige py-2 mt-2">
                <p class="w-48"><b>{{ $h->recipe->title }}</b></p>
                <form method="POST" action="{{ route('history.update', $h->id) }}" class="row">@csrf @method('PUT')
                    <input class="field" type="date" name="cooked_at" value="{{ $h->cooked_at->toDateString() }}" aria-label="Tanggal">
                    <input class="field w-20" type="number" name="servings" value="{{ $h->servings }}" aria-label="Porsi">
                    <input class="field w-20" type="number" name="rating" min="1" max="5" value="{{ $h->rating }}" placeholder="★" aria-label="Rating">
                    <input class="field" name="note" value="{{ $h->note }}" placeholder="Catatan" aria-label="Catatan">
                    <button class="btn-outline">Simpan</button>
                </form>
                <x-del :action="route('history.destroy', $h->id)" />
            </div>
        @endforeach
        {{ $history->links() }}
    </div>
</x-page>
