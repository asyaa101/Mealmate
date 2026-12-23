<x-page title="Data Pengguna">
    @include('admin.menu')
    <div class="card overflow-x-auto"><table class="tbl"><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Terdaftar</th></tr>
        @foreach ($users as $user)<tr><td>{{ $user->name }}</td><td>{{ $user->email }}</td><td>{{ $user->isAdmin() ? 'Admin' : 'Pengguna' }}</td><td>{{ $user->created_at->format('d-m-Y') }}</td></tr>@endforeach
    </table>{{ $users->links() }}</div>
</x-page>
