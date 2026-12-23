@props(['action', 'label' => 'Hapus'])
<form method="POST" action="{{ $action }}" data-confirm="Yakin ingin menghapus?" class="inline">
    @csrf @method('DELETE')
    <button class="btn-danger">{{ $label }}</button>
</form>
