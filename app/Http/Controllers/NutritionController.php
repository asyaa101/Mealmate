<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Recipe;
use App\Services\RecipeCalc;
use Carbon\Carbon;
use Illuminate\Http\Request;

class NutritionController extends Controller
{
    private const FIELDS = ['kcal', 'protein', 'carbs', 'fat', 'fiber'];

    public function index(Request $request)
    {
        $date = Carbon::parse($request->validate(['tanggal' => 'nullable|date'])['tanggal'] ?? today());
        $user = $request->user();
        $week = $user->nutritionLogs()->whereDate('date', '>=', $date->copy()->subDays(6))->whereDate('date', '<=', $date)->get()
            ->groupBy(fn ($l) => $l->date->toDateString());
        $logs = $week->get($date->toDateString(), collect());

        $calc = new RecipeCalc($user);
        $pref = $user->preference;
        $excluded = $user->excluded()->pluck('ingredients.id')->all();
        $recommended = RecipeCalc::recipes()->filter(fn ($r) => RecipeCalc::allowed($r, $excluded, $pref->diet_type))
            ->map(fn ($r) => ['recipe' => $r, 'info' => $calc->perServing($r)])
            ->sortBy(fn ($x) => match ($pref->diet_type) {
                'high_protein' => -$x['info']['protein'],
                'low_calorie' => $x['info']['kcal'],
                'low_carb' => $x['info']['carbs'],
                default => -$x['info']['fiber'],
            })->take(6);

        return view('nutrition', [
            'date' => $date, 'logs' => $logs,
            'totals' => collect(self::FIELDS)->mapWithKeys(fn ($f) => [$f => $logs->sum($f)]),
            'labels' => collect(range(6, 0))->map(fn ($i) => $date->copy()->subDays($i)->format('d/m')),
            'series' => collect(range(6, 0))->map(fn ($i) => round($week->get($date->copy()->subDays($i)->toDateString(), collect())->sum('kcal'))),
            'need' => $pref->calorieNeed(),
            'recommended' => $recommended,
            'recipes' => Recipe::orderBy('title')->get(),
            'ingredients' => Ingredient::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date', 'recipe_id' => 'nullable|required_without:ingredient_id|exists:recipes,id',
            'servings' => 'nullable|numeric|between:0.25,20', 'ingredient_id' => 'nullable|exists:ingredients,id',
            'grams' => 'nullable|required_with:ingredient_id|numeric|between:1,5000',
        ]);
        // Angka gizi selalu dari data bahan, tidak diketik bebas.
        if (! empty($data['recipe_id'])) {
            $recipe = Recipe::with(['items.ingredient', 'items.unit'])->findOrFail($data['recipe_id']);
            $per = (new RecipeCalc)->perServing($recipe);
            $servings = $data['servings'] ?? 1;
            $row = ['recipe_id' => $recipe->id, 'food_name' => $recipe->title, 'servings' => $servings];
            foreach (self::FIELDS as $f) {
                $row[$f] = $per[$f] * $servings;
            }
        } else {
            $ing = Ingredient::findOrFail($data['ingredient_id']);
            $row = ['food_name' => $ing->name.' ('.(float) $data['grams'].' g)', 'servings' => 1];
            foreach (self::FIELDS as $f) {
                $row[$f] = $ing->$f * $data['grams'] / 100;
            }
        }
        $request->user()->nutritionLogs()->create($row + ['date' => $data['date']]);

        return back()->with('ok', 'Makanan dicatat.');
    }

    public function update(Request $request, int $log)
    {
        $row = $request->user()->nutritionLogs()->findOrFail($log);
        $new = (float) $request->validate(['servings' => 'required|numeric|between:0.25,20'])['servings'];
        $ratio = $new / max(0.01, (float) $row->servings);
        $row->update(collect(self::FIELDS)->mapWithKeys(fn ($f) => [$f => $row->$f * $ratio])->all() + ['servings' => $new]);

        return back()->with('ok', 'Catatan diperbarui.');
    }

    public function destroy(Request $request, int $log)
    {
        $request->user()->nutritionLogs()->findOrFail($log)->delete();

        return back()->with('ok', 'Catatan dihapus.');
    }
}
