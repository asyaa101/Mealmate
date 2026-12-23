<x-page title="Kategori Resep">
    @include('admin.menu')
    <div class="card space-y-3">
        <form method="POST" action="{{ route('admin.categories.store') }}" class="row">@csrf<input class="field" name="name" placeholder="Kategori baru" required><button class="btn">Tambah</button></form>
        @foreach ($categories as $c)
            <div class="row"><form method="POST" action="{{ route('admin.categories.update', $c) }}" class="row">@csrf @method('PUT')<input class="field" name="name" value="{{ $c->name }}" aria-label="Nama"><button class="btn-outline">Simpan</button></form><x-del :action="route('admin.categories.destroy', $c)" /></div>
        @endforeach
    </div>
</x-page>
