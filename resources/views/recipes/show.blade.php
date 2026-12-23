@php $rp = fn ($v) => 'Rp'.number_format($v, 0, ',', '.'); $factor = $servings / max(1, $recipe->base_servings); @endphp
<x-page :title="$recipe->title">
    <div class="grid gap-6 lg:grid-cols-2">
        <div>
            @if ($recipe->photo)
                <img src="{{ asset($recipe->photo) }}" alt="{{ $recipe->title }}" class="w-full max-h-96 object-cover rounded-2xl">
                @if ($recipe->photo_credit)<p class="text-xs text-gray-500 mt-1 break-all">Foto: {{ $recipe->photo_credit }}</p>@endif
            @else
                <div class="h-64 bg-beige rounded-2xl flex items-center justify-center text-6xl" aria-hidden="true">🍽️</div>
            @endif
        </div>
        <div class="card space-y-2">
            <p>{{ $recipe->description }}</p>
            <p>@foreach ($recipe->categories as $c)<span class="badge">{{ $c->name }}</span> @endforeach</p>
            <p>Persiapan {{ $recipe->prep_minutes }} menit · Memasak {{ $recipe->cook_minutes }} menit · {{ $recipe->difficulty }}</p>
            <p><b>Per porsi:</b> {{ round($info['kcal']) }} kkal · protein {{ $info['protein'] }} g · karbohidrat {{ $info['carbs'] }} g · lemak {{ $info['fat'] }} g · serat {{ $info['fiber'] }} g</p>
            <p><b>Estimasi biaya:</b> {{ $rp($info['cost']) }} per porsi, {{ $rp($info['cost'] * $servings) }} untuk {{ $servings }} porsi</p>
            @if ($info['missing_price'])<p class="badge-warn">Harga belum tersedia: {{ implode(', ', $info['missing_price']) }}</p>@endif
            <p class="text-xs text-gray-500">Gizi dihitung dari data USDA FoodData Central. Ini estimasi, bukan pengganti konsultasi ahli gizi.</p>
            <form class="row"><label class="lbl">Jumlah porsi<input class="field w-24" type="number" name="porsi" min="1" max="50" value="{{ $servings }}"></label><button class="btn-outline">Ubah porsi</button></form>
        </div>
    </div>
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card"><h3>Bahan untuk {{ $servings }} porsi</h3>
            <ul class="list-disc pl-5">
                @foreach ($recipe->items as $i)<li>{{ round($i->quantity * $factor, 2) }} {{ $i->unit?->name }} {{ $i->ingredient->name }}</li>@endforeach
            </ul>
        </div>
        <div class="card"><h3>Langkah memasak</h3>
            <ol class="list-decimal pl-5 space-y-1">@foreach ($recipe->steps as $s)<li>{{ $s->instruction }}</li>@endforeach</ol>
            @if ($recipe->tips)<p class="mt-3"><b>Tips:</b> {{ $recipe->tips }}</p>@endif
        </div>
    </div>
    @auth
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="card space-y-3"><h3>Simpan & catatan pribadi</h3>
                <form method="POST" action="{{ route('recipes.save', $recipe) }}" class="space-y-2">@csrf
                    <textarea name="personal_note" class="field w-full" placeholder="Catatan pribadi (opsional)">{{ $saved?->personal_note }}</textarea>
                    <button class="btn">{{ $saved ? 'Perbarui catatan' : 'Simpan resep' }}</button>
                </form>
                @if ($saved)<x-del :action="route('recipes.unsave', $recipe)" label="Hapus dari simpanan" />@endif
            </div>
            <div class="card space-y-3"><h3>Rencanakan</h3>
                <form method="POST" action="{{ route('planner.store') }}" class="row">@csrf
                    <input type="hidden" name="recipe_id" value="{{ $recipe->id }}"><input type="hidden" name="servings" value="{{ $servings }}">
                    <input class="field" type="date" name="date" value="{{ today()->toDateString() }}" required>
                    <select class="field" name="meal_type">@foreach (\App\Services\MealPlanGenerator::MEALS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                    <button class="btn">Tambah ke Meal Planner</button>
                </form>
                <form method="POST" action="{{ route('shopping.store') }}">@csrf
                    <input type="hidden" name="recipes[]" value="{{ $recipe->id }}"><input type="hidden" name="servings" value="{{ $servings }}">
                    <button class="btn-outline">Tambah bahan ke Daftar Belanja</button>
                </form>
                <form method="POST" action="{{ route('history.store') }}" class="row">@csrf
                    <input type="hidden" name="recipe_id" value="{{ $recipe->id }}"><input type="hidden" name="servings" value="{{ $servings }}">
                    <input type="hidden" name="cooked_at" value="{{ today()->toDateString() }}">
                    <label class="text-sm"><input type="checkbox" name="use_stock" value="1" checked> Kurangi stok dapur</label>
                    <button class="btn-outline">Sudah saya masak</button>
                </form>
            </div>
        </div>
    @endauth
    <div class="card space-y-3"><h3>Ulasan</h3>
        @forelse ($recipe->reviews as $r)<p><b>{{ $r->user->name }}</b> {{ str_repeat('★', $r->rating) }} {{ $r->comment }}</p>@empty<p>Belum ada ulasan.</p>@endforelse
        @auth
            <form method="POST" action="{{ route('recipes.review', $recipe) }}" class="row">@csrf
                <label class="lbl">Rating<select class="field" name="rating">@foreach ([5, 4, 3, 2, 1] as $n)<option @selected($mine?->rating === $n)>{{ $n }}</option>@endforeach</select></label>
                <input class="field grow" name="comment" placeholder="Komentar" value="{{ $mine?->comment }}">
                <button class="btn">{{ $mine ? 'Perbarui ulasan' : 'Kirim ulasan' }}</button>
            </form>
            @if ($mine)<x-del :action="route('recipes.unreview', $recipe)" label="Hapus ulasan saya" />@endif
        @else
            <p><a class="link" href="{{ route('login') }}">Masuk</a> untuk menyimpan resep dan memberi ulasan.</p>
        @endauth
    </div>
</x-page>
