<x-page title="Bahan, Gizi & Harga">
    @include('admin.menu')
    <a class="btn" href="{{ route('admin.ingredients.create') }}">Tambah bahan</a>
    <div class="card overflow-x-auto"><table class="tbl"><tr><th>Nama</th><th>Kategori</th><th>kkal/100 g</th><th>Sumber gizi</th></tr>
        @foreach ($ingredients as $i)<tr><td><a class="link" href="{{ route('admin.ingredients.edit', $i) }}">{{ $i->name }}</a></td><td>{{ $i->category }}</td><td>{{ (float) $i->kcal }}</td><td>{{ $i->nutrition_source }}</td></tr>@endforeach
    </table>{{ $ingredients->links() }}</div>
</x-page>
