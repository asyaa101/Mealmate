<x-page title="Ulasan Resep">
    @include('admin.menu')
    <div class="card overflow-x-auto"><table class="tbl"><tr><th>Resep</th><th>Pengguna</th><th>Rating</th><th>Komentar</th><th></th></tr>
        @forelse ($reviews as $r)<tr><td>{{ $r->recipe->title }}</td><td>{{ $r->user->name }}</td><td>{{ $r->rating }}</td><td>{{ $r->comment }}</td><td><x-del :action="route('admin.reviews.destroy', $r)" /></td></tr>
        @empty<tr><td colspan="5">Belum ada ulasan.</td></tr>@endforelse
    </table>{{ $reviews->links() }}</div>
</x-page>
