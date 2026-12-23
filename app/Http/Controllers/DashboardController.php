<?php

namespace App\Http\Controllers;

use App\Models\MealPlanItem;
use App\Services\RecipeCalc;
use App\Services\RecipeMatcher;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $calc = new RecipeCalc($user);
        $pantry = $user->pantry()->with(['ingredient', 'unit'])->get();
        $excluded = $user->excluded()->pluck('ingredients.id')->all();
        $recipes = RecipeCalc::recipes()->filter(fn ($r) => RecipeCalc::allowed($r, $excluded, $user->preference->diet_type));
        $matches = RecipeMatcher::match($recipes, $pantry->reject->isExpired()->pluck('ingredient_id')->all(), $pantry->filter->isExpiring()->pluck('ingredient_id')->all(), 'expiring');

        $mine = fn () => MealPlanItem::whereHas('plan', fn ($q) => $q->where('user_id', $user->id))->with(['recipe.items.ingredient', 'recipe.items.unit']);
        $budget = $user->budgets()->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())->latest('id')->first();
        $spent = $budget ? $mine()->whereDate('date', '>=', $budget->start_date)->whereDate('date', '<=', $budget->end_date)->get()
            ->sum(fn ($i) => $calc->perServing($i->recipe)['cost'] * $i->servings) : 0;
        $list = $user->shoppingLists()->where('status', 'aktif')->withCount(['items', 'items as checked_count' => fn ($q) => $q->where('is_checked', true)])->latest('id')->first();

        return view('dashboard', [
            // Tanpa stok: pilih satu resep yang berganti tiap hari.
            'suggestions' => $matches->isNotEmpty() ? $matches->take(3)->pluck('recipe') : $recipes->values()->nth(max(1, intdiv($recipes->count(), 3)), today()->dayOfYear % max(1, intdiv($recipes->count(), 3)))->take(3),
            'today' => $mine()->whereDate('date', today())->get(),
            'pantry' => $pantry,
            'list' => $list,
            'budget' => $budget,
            'spent' => $spent,
            'eaten' => $user->nutritionLogs()->whereDate('date', today())->sum('kcal'),
            'need' => $user->preference->calorieNeed(),
        ]);
    }
}
