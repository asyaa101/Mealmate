<?php

namespace App\Services;

use App\Models\MealPlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class MealPlanGenerator
{
    public const MEALS = ['sarapan' => 'Sarapan', 'makan-siang' => 'Makan siang', 'makan-malam' => 'Makan malam', 'camilan' => 'Camilan'];

    /**
     * Untuk tiap hari dicoba banyak kombinasi acak, diambil yang skornya terbaik
     * (biaya, target kalori, pengulangan, bahan tersedia).
     */
    public function generate(User $user, Carbon $start, int $days, int $servings, ?int $dailyBudget, int $targetKcal, array $meals, ?string $category = null): MealPlan
    {
        $pref = $user->preference;
        $calc = new RecipeCalc($user);
        $excluded = $user->excluded()->pluck('ingredients.id')->all();
        $have = $user->pantry()->get()->reject->isExpired()->pluck('ingredient_id')->all();
        $recipes = RecipeCalc::recipes()->filter(fn ($r) => RecipeCalc::allowed($r, $excluded, $pref->diet_type));
        $info = $recipes->mapWithKeys(fn ($r) => [$r->id => $calc->perServing($r) + [
            'have' => $r->items->whereIn('ingredient_id', $have)->count() / max(1, $r->items->count()),
        ]]);

        $pools = [];
        foreach ($meals as $meal) {
            $pool = $recipes->filter(fn ($r) => $r->categories->contains('slug', $meal));
            $preferred = $category ? $pool->filter(fn ($r) => $r->categories->contains('slug', $category)) : $pool;
            $pool = $preferred->isNotEmpty() ? $preferred : $pool;
            if ($pool->isEmpty()) {
                throw ValidationException::withMessages(['meals' => 'Tidak ada resep '.self::MEALS[$meal].' yang sesuai preferensi Anda.']);
            }
            $pools[$meal] = $pool->values();
        }

        $lastUsed = [];
        $rows = [];
        for ($d = 0; $d < $days; $d++) {
            $best = null;
            for ($try = 0; $try < 200; $try++) {
                $pick = array_map(fn ($pool) => $pool->random(), $pools);
                $sum = fn (string $key) => array_sum(array_map(fn ($r) => $info[$r->id][$key], $pick));
                $score = abs($sum('kcal') - $targetKcal);
                if ($dailyBudget) {
                    $score += max(0, $sum('cost') * $servings - $dailyBudget) / 10;
                }
                if (count(array_unique(array_map(fn ($r) => $r->id, $pick))) < count($pick)) {
                    $score += 1000;
                }
                foreach ($pick as $r) {
                    if (isset($lastUsed[$r->id]) && $d - $lastUsed[$r->id] <= 2) {
                        $score += 150;
                    }
                }
                $score -= $sum('have') * 40;
                $score += match ($pref->diet_type) {
                    'high_protein' => -$sum('protein') * 6,
                    'low_carb' => $sum('carbs') * 2,
                    default => 0,
                };
                if ($pref->food_preference) {
                    foreach ($pick as $r) {
                        $score -= str_contains(mb_strtolower($r->title), mb_strtolower($pref->food_preference)) ? 100 : 0;
                    }
                }
                if ($best === null || $score < $best[0]) {
                    $best = [$score, $pick];
                }
            }
            foreach ($best[1] as $meal => $recipe) {
                $lastUsed[$recipe->id] = $d;
                $rows[] = ['recipe_id' => $recipe->id, 'date' => $start->copy()->addDays($d), 'meal_type' => $meal, 'servings' => $servings];
            }
        }

        $plan = $user->mealPlans()->create([
            'name' => "Menu $days hari mulai ".$start->format('d-m-Y'),
            'period' => $days > 7 ? 'bulanan' : ($days > 1 ? 'mingguan' : 'harian'),
            'start_date' => $start,
            'end_date' => $start->copy()->addDays($days - 1),
        ]);
        // Menu lama pada tanggal dan waktu makan yang sama diganti.
        \App\Models\MealPlanItem::whereHas('plan', fn ($q) => $q->where('user_id', $user->id))
            ->whereDate('date', '>=', $start)->whereDate('date', '<=', $plan->end_date)
            ->whereIn('meal_type', $meals)->delete();
        $plan->items()->createMany($rows);

        return $plan;
    }
}
