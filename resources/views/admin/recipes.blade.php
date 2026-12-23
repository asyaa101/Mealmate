<x-page title="Kelola Resep">
    @include('admin.menu')
    <a class="btn" href="{{ route('admin.recipes.create') }}">Tambah resep</a>
    <div class="card overflow-x-auto"><table class="tbl"><tr><th>Judul</th><th>Kesulitan</th><th></th></tr>
        @foreach ($recipes as $r)<tr><td><a class="link" href="{{ route('admin.recipes.edit', $r->id) }}">{{ $r->title }}</a></td><td>{{ $r->difficulty }}</td><td><x-del :action="route('admin.recipes.destroy', $r->id)" /></td></tr>@endforeach
    </table>{{ $recipes->links() }}</div>
</x-page>
