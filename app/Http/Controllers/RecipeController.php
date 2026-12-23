<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Models\RecipeCategory;
use App\Services\RecipeCalc;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class RecipeController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'q' => 'nullable|string|max:100', 'kategori' => 'nullable|string', 'waktu' => 'nullable|integer',
            'kesulitan' => 'nullable|string', 'harga' => 'nullable|integer', 'kalori' => 'nullable|integer',
        ]);
        $calc = new RecipeCalc($request->user());
        // shortcut: filter harga/kalori dihitung di PHP; pindahkan ke query bila resep sudah ribuan.
        $recipes = RecipeCalc::recipes()->map(fn ($r) => ['recipe' => $r, 'info' => $calc->perServing($r)])
            ->filter(fn ($x) => (empty($f['q']) || str_contains(mb_strtolower($x['recipe']->title), mb_strtolower($f['q'])))
                && (empty($f['kategori']) || $x['recipe']->categories->contains('slug', $f['kategori']))
                && (empty($f['waktu']) || $x['recipe']->prep_minutes + $x['recipe']->cook_minutes <= $f['waktu'])
                && (empty($f['kesulitan']) || $x['recipe']->difficulty === $f['kesulitan'])
                && (empty($f['harga']) || $x['info']['cost'] <= $f['harga'])
                && (empty($f['kalori']) || $x['info']['kcal'] <= $f['kalori']))->values();
        $page = LengthAwarePaginator::resolveCurrentPage();

        return view('recipes.index', [
            'recipes' => new LengthAwarePaginator($recipes->forPage($page, 12), $recipes->count(), 12, $page, ['path' => $request->url(), 'query' => $request->query()]),
            'categories' => RecipeCategory::orderBy('name')->get(),
            'f' => $f,
        ]);
    }

    public function show(Request $request, Recipe $recipe)
    {
        $recipe->load(['items.ingredient', 'items.unit', 'steps', 'categories', 'reviews.user']);
        $user = $request->user();

        return view('recipes.show', [
            'recipe' => $recipe,
            'info' => (new RecipeCalc($user))->perServing($recipe),
            'servings' => min(50, max(1, (int) $request->query('porsi', $user ? max($user->preference->servings, 1) : $recipe->base_servings))),
            'saved' => $user?->savedRecipes()->where('recipe_id', $recipe->id)->first(),
            'mine' => $recipe->reviews->firstWhere('user_id', $user?->id),
        ]);
    }

    public function save(Request $request, Recipe $recipe)
    {
        $data = $request->validate(['personal_note' => 'nullable|string|max:2000']);
        $request->user()->savedRecipes()->updateOrCreate(['recipe_id' => $recipe->id], $data);

        return back()->with('ok', 'Resep tersimpan.');
    }

    public function unsave(Request $request, Recipe $recipe)
    {
        $request->user()->savedRecipes()->where('recipe_id', $recipe->id)->delete();

        return back()->with('ok', 'Resep dihapus dari simpanan.');
    }

    public function review(Request $request, Recipe $recipe)
    {
        $data = $request->validate(['rating' => 'required|integer|between:1,5', 'comment' => 'nullable|string|max:1000']);
        $recipe->reviews()->updateOrCreate(['user_id' => $request->user()->id], $data);

        return back()->with('ok', 'Ulasan tersimpan.');
    }

    public function unreview(Request $request, Recipe $recipe)
    {
        $recipe->reviews()->where('user_id', $request->user()->id)->delete();

        return back()->with('ok', 'Ulasan dihapus.');
    }
}
