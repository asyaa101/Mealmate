<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Services\RecipeCalc;
use App\Services\RecipeMatcher;
use Illuminate\Http\Request;

class FinderController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'bahan' => 'array', 'bahan.*' => 'integer', 'ketik' => 'nullable|string|max:500',
            'pantry' => 'nullable|boolean', 'urut' => 'nullable|in:match,fewest,expiring',
        ]);
        $user = $request->user();
        $ingredients = Ingredient::where('is_basic', false)->orderBy('name')->get();
        $pantry = $user->pantry()->get()->reject->isExpired();

        $ids = collect($data['bahan'] ?? [])->map(fn ($i) => (int) $i);
        $unknown = [];
        foreach (array_filter(array_map('trim', explode(',', $data['ketik'] ?? ''))) as $name) {
            $found = $ingredients->first(fn ($i) => mb_strtolower($i->name) === mb_strtolower($name))
                ?? $ingredients->first(fn ($i) => str_contains(mb_strtolower($i->name), mb_strtolower($name)));
            $found ? $ids->push($found->id) : $unknown[] = $name;
        }
        if ($data['pantry'] ?? false) {
            $ids = $ids->merge($pantry->pluck('ingredient_id'));
        }
        $ids = $ids->unique()->values()->all();

        $excluded = $user->excluded()->pluck('ingredients.id')->all();
        $recipes = RecipeCalc::recipes()->filter(fn ($r) => RecipeCalc::allowed($r, $excluded, $user->preference->diet_type));

        return view('finder', [
            'groups' => $ingredients->groupBy('category'),
            'selected' => $ids,
            'unknown' => $unknown,
            'f' => $data,
            'results' => $ids ? RecipeMatcher::match($recipes, $ids, $pantry->filter->isExpiring()->pluck('ingredient_id')->all(), $data['urut'] ?? 'match') : null,
        ]);
    }
}
