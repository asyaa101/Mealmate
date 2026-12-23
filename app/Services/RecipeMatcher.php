<?php

namespace App\Services;

use App\Models\Recipe;
use Illuminate\Support\Collection;

class RecipeMatcher
{
    /**
     * cocok = bahan wajib yang dimiliki / total bahan wajib x 100.
     * Bumbu dasar (opsional) tidak dihitung.
     *
     * @param  Collection<int, Recipe>  $recipes
     */
    public static function match(Collection $recipes, array $haveIds, array $expiringIds = [], string $sort = 'match'): Collection
    {
        $results = $recipes->map(function (Recipe $recipe) use ($haveIds, $expiringIds) {
            $required = $recipe->items->where('is_optional', false);
            [$have, $missing] = $required->partition(fn ($i) => in_array($i->ingredient_id, $haveIds));

            return [
                'recipe' => $recipe,
                'percent' => $required->count() ? round($have->count() / $required->count() * 100, 2) : 0,
                'have' => $have->map(fn ($i) => $i->ingredient->name)->values()->all(),
                'missing' => $missing->map(fn ($i) => $i->ingredient->name)->values()->all(),
                'expiring' => $have->whereIn('ingredient_id', $expiringIds)->count(),
            ];
        })->filter(fn ($r) => $r['percent'] > 0);

        $order = [fn ($a, $b) => $b['percent'] <=> $a['percent'], fn ($a, $b) => count($a['missing']) <=> count($b['missing'])];
        if ($sort === 'fewest') {
            $order = array_reverse($order);
        }
        if ($sort === 'expiring') {
            array_unshift($order, fn ($a, $b) => $b['expiring'] <=> $a['expiring']);
        }

        return $results->sortBy($order)->values();
    }
}
