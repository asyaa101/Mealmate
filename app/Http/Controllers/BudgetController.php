<?php

namespace App\Http\Controllers;

use App\Models\BudgetPlan;
use App\Models\Ingredient;
use App\Models\IngredientPrice;
use App\Models\MealPlanItem;
use App\Models\Unit;
use App\Services\MealPlanGenerator;
use App\Services\RecipeCalc;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BudgetController extends Controller
{
    private const DAYS = ['harian' => 1, 'mingguan' => 7, 'bulanan' => 30];

    public function index(Request $request)
    {
        $user = $request->user();
        $calc = new RecipeCalc($user);
        $family = $user->preference->family_size;
        $excluded = $user->excluded()->pluck('ingredients.id')->all();
        $recipes = RecipeCalc::recipes()->filter(fn ($r) => RecipeCalc::allowed($r, $excluded, $user->preference->diet_type))
            ->map(fn ($r) => ['recipe' => $r, 'cost' => $calc->perServing($r)['cost'] * $family])->sortBy('cost')->values();

        $budgets = $user->budgets()->latest('id')->get()->map(function (BudgetPlan $b) use ($user, $calc) {
            $cost = MealPlanItem::whereHas('plan', fn ($q) => $q->where('user_id', $user->id))
                ->whereDate('date', '>=', $b->start_date)->whereDate('date', '<=', $b->end_date)
                ->with(['recipe.items.ingredient', 'recipe.items.unit'])->get()
                ->sum(fn ($i) => $calc->perServing($i->recipe)['cost'] * $i->servings);

            return ['plan' => $b, 'cost' => $cost, 'remaining' => $b->amount - $cost];
        });

        // Jatah per kali makan (3x sehari) dari anggaran terbaru.
        $latest = $budgets->first();
        $perMeal = $latest ? $latest['plan']->amount / self::DAYS[$latest['plan']->period] / 3 : null;
        $affordable = $perMeal ? $recipes->filter(fn ($r) => $r['cost'] <= $perMeal) : collect();

        return view('budget', [
            'budgets' => $budgets,
            'perMeal' => $perMeal,
            'affordable' => $affordable->sortByDesc('cost')->take(8),
            'cheapest' => $recipes->take(6),
            'family' => $family,
            'ingredients' => Ingredient::orderBy('name')->get(),
            'units' => Unit::orderBy('name')->get(),
            'prices' => IngredientPrice::with(['ingredient', 'unit'])->where('user_id', $user->id)->latest('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['period' => ['required', Rule::in(array_keys(self::DAYS))], 'amount' => 'required|integer|between:1000,1000000000', 'start_date' => 'required|date']);
        $data['end_date'] = Carbon::parse($data['start_date'])->addDays(self::DAYS[$data['period']] - 1);
        $request->user()->budgets()->create($data);

        return back()->with('ok', 'Anggaran tersimpan.');
    }

    public function update(Request $request, int $budget)
    {
        $data = $request->validate(['amount' => 'required|integer|between:1000,1000000000']);
        $request->user()->budgets()->findOrFail($budget)->update($data);

        return back()->with('ok', 'Anggaran diperbarui.');
    }

    public function destroy(Request $request, int $budget)
    {
        $request->user()->budgets()->findOrFail($budget)->delete();

        return back()->with('ok', 'Anggaran dihapus.');
    }

    public function generate(Request $request, int $budget, MealPlanGenerator $generator)
    {
        $b = $request->user()->budgets()->findOrFail($budget);
        $pref = $request->user()->preference;
        $days = self::DAYS[$b->period];
        $plan = $generator->generate($request->user(), $b->start_date, $days, $pref->family_size, (int) ($b->amount / $days),
            $pref->diet_type === 'low_calorie' ? 1500 : ($pref->calorieNeed() ?? 2000), ['sarapan', 'makan-siang', 'makan-malam']);
        $b->update(['meal_plan_id' => $plan->id]);

        return back()->with('ok', 'Menu sesuai anggaran dibuat. Lihat atau ubah di Meal Planner.');
    }

    public function price(Request $request)
    {
        $data = $request->validate(['ingredient_id' => 'required|exists:ingredients,id', 'price' => 'required|integer|between:1,100000000', 'quantity' => 'required|numeric|gt:0', 'unit_id' => 'required|exists:units,id']);
        $grams = Ingredient::findOrFail($data['ingredient_id'])->grams((float) $data['quantity'], Unit::find($data['unit_id']));
        if ($grams === null) {
            return back()->withErrors(['unit_id' => 'Satuan itu tidak bisa dipakai untuk bahan ini. Gunakan g atau kg.']);
        }
        IngredientPrice::create($data + ['user_id' => $request->user()->id, 'effective_date' => today()]);

        return back()->with('ok', 'Harga Anda tersimpan dan dipakai dalam perhitungan.');
    }

    public function removePrice(Request $request, int $price)
    {
        IngredientPrice::where('user_id', $request->user()->id)->findOrFail($price)->delete();

        return back()->with('ok', 'Harga dihapus.');
    }
}
