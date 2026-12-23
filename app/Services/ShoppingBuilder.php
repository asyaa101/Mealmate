<?php

namespace App\Services;

use App\Models\ShoppingList;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ShoppingBuilder
{
    /**
     * beli = max(0, kebutuhan - stok pantry yang belum kedaluwarsa), dalam gram.
     *
     * @param  iterable<array{0: \App\Models\Recipe, 1: int}>  $wanted  pasangan [resep, porsi]
     */
    public function build(User $user, iterable $wanted, string $name, ?int $mealPlanId = null): ShoppingList
    {
        $calc = new RecipeCalc($user);
        $need = $loose = $ingredients = [];
        foreach ($wanted as [$recipe, $servings]) {
            foreach ($recipe->items as $item) {
                $qty = $item->quantity * $servings / max(1, $recipe->base_servings);
                $grams = $item->ingredient->grams($qty, $item->unit);
                $ingredients[$item->ingredient_id] = $item->ingredient;
                if ($grams === null) { // satuan tak bisa dikonversi: jangan dijumlahkan paksa
                    $key = $item->ingredient_id.'-'.$item->unit_id;
                    $loose[$key] = [$item->ingredient_id, ($loose[$key][1] ?? 0) + $qty, $item->unit_id];
                } else {
                    $need[$item->ingredient_id] = ($need[$item->ingredient_id] ?? 0) + $grams;
                }
            }
        }
        foreach ($user->pantry()->with(['ingredient', 'unit'])->get()->reject->isExpired() as $stock) {
            if (isset($need[$stock->ingredient_id])) {
                $need[$stock->ingredient_id] -= $stock->grams() ?? 0;
            }
        }
        unset($ingredients[0]);
        $gram = Unit::where('name', 'g')->firstOrFail();

        return DB::transaction(function () use ($user, $name, $mealPlanId, $need, $loose, $ingredients, $calc, $gram) {
            $list = $user->shoppingLists()->create(['name' => $name, 'meal_plan_id' => $mealPlanId]);
            foreach ($need as $id => $grams) {
                $ing = $ingredients[$id];
                if ($grams <= 0.01 || $ing->name === 'Air') {
                    continue;
                }
                $piece = $ing->unit?->type === 'buah' && $ing->grams_per_piece > 0;
                $qty = $piece ? ceil(round($grams / $ing->grams_per_piece, 3)) : ceil($grams);
                $ppg = $calc->pricePerGram($id);
                $list->items()->create([
                    'ingredient_id' => $id,
                    'category' => $ing->category,
                    'quantity' => $qty,
                    'unit_id' => $piece ? $ing->unit_id : $gram->id,
                    'estimated_price' => $ppg === null ? null : (int) round($ppg * ($piece ? $qty * $ing->grams_per_piece : $qty)),
                ]);
            }
            foreach ($loose as [$id, $qty, $unitId]) {
                $list->items()->create(['ingredient_id' => $id, 'category' => $ingredients[$id]->category, 'quantity' => $qty, 'unit_id' => $unitId]);
            }

            return $list;
        });
    }
}
