<x-page title="Admin">
    @include('admin.menu')
    <div class="grid-cards">@foreach ($counts as $k => $v)<div class="card"><p>{{ $k }}</p><p class="text-3xl font-semibold text-forest">{{ $v }}</p></div>@endforeach</div>
</x-page>
