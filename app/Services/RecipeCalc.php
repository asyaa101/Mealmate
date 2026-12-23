<?php

namespace App\Services;

use App\Models\IngredientPrice;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Collection;

/** Gizi dan biaya dihitung dari bahan; tidak disimpan di database. */
class RecipeCalc
{
    private array $prices = [];

    public function __construct(?User $user = null)
    {
        // Harga pengguna menimpa harga admin; yang terbaru menang.
        $rows = IngredientPrice::with(['ingredient', 'unit'])
            ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user?->id))
            ->orderByRaw('user_id is not null')->orderBy('effective_date')->orderBy('id')->get();
        foreach ($rows as $row) {
            $grams = $row->ingredient?->grams((float) $row->quantity, $row->unit);
            if ($grams > 0) {
                $this->prices[$row->ingredient_id] = $row->price / $grams;
            }
        }
    }

    public static function recipes(): Collection
    {
        return Recipe::with(['items.ingredient', 'items.unit', 'categories'])->withAvg('reviews', 'rating')->orderBy('title')->get();
    }

    public function pricePerGram(int $ingredientId): ?float
    {
        return $this->prices[$ingredientId] ?? null;
    }

    /** Nilai per porsi. missing_price berisi bahan tanpa harga (tidak dihitung Rp0 diam-diam). */
    public function perServing(Recipe $recipe): array
    {
        $total = ['kcal' => 0, 'protein' => 0, 'carbs' => 0, 'fat' => 0, 'fiber' => 0, 'cost' => 0];
        $missing = [];
        foreach ($recipe->items as $item) {
            $grams = $item->ingredient->grams((float) $item->quantity, $item->unit) ?? 0;
            foreach (['kcal', 'protein', 'carbs', 'fat', 'fiber'] as $n) {
                $total[$n] += $grams / 100 * $item->ingredient->$n;
            }
            $ppg = $this->pricePerGram($item->ingredient_id);
            if ($ppg === null) {
                $missing[] = $item->ingredient->name;
            } else {
                $total['cost'] += $grams * $ppg;
            }
        }
        $per = array_map(fn ($v) => round($v / max(1, $recipe->base_servings), 1), $total);

        return $per + ['missing_price' => $missing];
    }

    /** Boleh tidaknya resep untuk pengguna: alergi, bahan tidak disukai, dan pola makan. */
    public static function allowed(Recipe $recipe, array $excludedIds, string $diet): bool
    {
        foreach ($recipe->items as $item) {
            $animal = $item->ingredient->animal;
            if (in_array($item->ingredient_id, $excludedIds)
                || ($diet === 'vegetarian' && $animal === 'daging')
                || ($diet === 'plant_based' && $animal)) {
                return false;
            }
        }

        return true;
    }
}
