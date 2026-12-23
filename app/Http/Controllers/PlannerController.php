<?php

namespace App\Http\Controllers;

use App\Models\MealPlanItem;
use App\Models\Recipe;
use App\Models\RecipeCategory;
use App\Models\User;
use App\Services\MealPlanGenerator;
use App\Services\RecipeCalc;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlannerController extends Controller
{
    private const DAYS = ['harian' => 1, 'mingguan' => 7, 'bulanan' => 30];

    public function index(Request $request)
    {
        $data = $request->validate(['tampilan' => ['nullable', Rule::in(array_keys(self::DAYS))], 'mulai' => 'nullable|date']);
        $view = $data['tampilan'] ?? 'mingguan';
        $start = isset($data['mulai']) ? Carbon::parse($data['mulai']) : today();
        $end = $start->copy()->addDays(self::DAYS[$view] - 1);
        $user = $request->user();
        $calc = new RecipeCalc($user);

        $items = $this->items($user)->with(['recipe.items.ingredient', 'recipe.items.unit'])
            ->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->get();
        $info = $items->pluck('recipe')->unique('id')->mapWithKeys(fn ($r) => [$r->id => $calc->perServing($r)]);

        return view('planner', [
            'view' => $view, 'start' => $start, 'days' => self::DAYS[$view],
            'items' => $items->groupBy(fn ($i) => $i->date->toDateString()),
            'info' => $info,
            'totalCost' => $items->sum(fn ($i) => $info[$i->recipe_id]['cost'] * $i->servings),
            'recipes' => Recipe::orderBy('title')->get(),
            'categories' => RecipeCategory::orderBy('name')->get(),
            'pref' => $user->preference,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'recipe_id' => ['required', Rule::exists('recipes', 'id')->whereNull('deleted_at')],
            'date' => 'required|date', 'meal_type' => ['required', Rule::in(array_keys(MealPlanGenerator::MEALS))],
            'servings' => 'required|integer|between:1,50',
        ]);
        $date = Carbon::parse($data['date']);
        $this->items($request->user())->whereDate('date', $date)->where('meal_type', $data['meal_type'])->delete();
        $this->planFor($request->user(), $date)->items()->create($data);

        return back()->with('ok', 'Menu ditambahkan.');
    }

    public function update(Request $request, int $item)
    {
        $data = $request->validate([
            'recipe_id' => ['required', Rule::exists('recipes', 'id')->whereNull('deleted_at')],
            'servings' => 'required|integer|between:1,50',
        ]);
        $this->items($request->user())->findOrFail($item)->update($data);

        return back()->with('ok', 'Menu diperbarui.');
    }

    public function destroy(Request $request, int $item)
    {
        $this->items($request->user())->findOrFail($item)->delete();

        return back()->with('ok', 'Menu dihapus.');
    }

    /** Salin menu dari hari sebelumnya. */
    public function copy(Request $request)
    {
        $date = Carbon::parse($request->validate(['date' => 'required|date'])['date']);
        $source = $this->items($request->user())->whereDate('date', $date->copy()->subDay())->get();
        if ($source->isEmpty()) {
            return back()->withErrors(['date' => 'Hari sebelumnya belum punya menu.']);
        }
        $this->items($request->user())->whereDate('date', $date)->delete();
        $this->planFor($request->user(), $date)->items()->createMany(
            $source->map(fn ($i) => ['recipe_id' => $i->recipe_id, 'meal_type' => $i->meal_type, 'servings' => $i->servings, 'date' => $date])->all()
        );

        return back()->with('ok', 'Menu hari sebelumnya disalin.');
    }

    public function generate(Request $request, MealPlanGenerator $generator)
    {
        $data = $request->validate([
            'start' => 'required|date', 'days' => ['required', Rule::in(array_values(self::DAYS))],
            'servings' => 'required|integer|between:1,50', 'budget' => 'nullable|integer|min:0',
            'kcal' => 'required|integer|between:1200,4000', 'category' => 'nullable|string',
            'meals' => 'required|array', 'meals.*' => Rule::in(array_keys(MealPlanGenerator::MEALS)),
        ]);
        $generator->generate($request->user(), Carbon::parse($data['start']), (int) $data['days'], (int) $data['servings'],
            isset($data['budget']) ? (int) $data['budget'] : null, (int) $data['kcal'], $data['meals'], $data['category'] ?? null);
        $view = array_search((int) $data['days'], self::DAYS);

        return redirect()->route('planner', ['tampilan' => $view, 'mulai' => $data['start']])->with('ok', 'Menu dibuat. Anda bisa mengubahnya.');
    }

    private function items(User $user)
    {
        return MealPlanItem::whereHas('plan', fn ($q) => $q->where('user_id', $user->id));
    }

    private function planFor(User $user, Carbon $date)
    {
        return $user->mealPlans()->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date)->latest('id')->first()
            ?? $user->mealPlans()->create(['name' => 'Menu '.$date->format('d-m-Y'), 'period' => 'harian', 'start_date' => $date, 'end_date' => $date]);
    }
}
