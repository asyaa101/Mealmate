@props(['recipe', 'info' => null])
<a href="{{ route('recipes.show', $recipe) }}" class="block bg-white rounded-2xl border border-beige overflow-hidden hover:shadow-md">
    @if ($recipe->photo)
        <img src="{{ asset($recipe->photo) }}" alt="{{ $recipe->title }}" class="h-36 w-full object-cover">
    @else
        <div class="h-36 bg-beige flex items-center justify-center text-4xl" aria-hidden="true">🍽️</div>
    @endif
    <div class="p-3 text-sm">
        <p class="font-semibold text-forest text-base">{{ $recipe->title }}</p>
        <p class="text-gray-600">{{ $recipe->prep_minutes + $recipe->cook_minutes }} menit · {{ $recipe->difficulty }} · {{ $recipe->base_servings }} porsi</p>
        @if ($info)
            <p>{{ round($info['kcal']) }} kkal · {{ round($info['protein']) }} g protein</p>
            <p>±Rp{{ number_format($info['cost'], 0, ',', '.') }}/porsi</p>
        @endif
        @if ($recipe->reviews_avg_rating)<p>★ {{ number_format($recipe->reviews_avg_rating, 1) }}</p>@endif
        {{ $slot }}
    </div>
</a>
