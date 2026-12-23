<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\IngredientPrice;
use App\Models\Recipe;
use App\Models\RecipeCategory;
use App\Models\RecipeReview;
use App\Models\Unit;
use App\Models\User;
use App\Services\RecipeCalc;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', ['counts' => [
            'Resep' => Recipe::count(), 'Bahan' => Ingredient::count(), 'Pengguna' => User::count(), 'Ulasan' => RecipeReview::count(),
        ]]);
    }

    public function users()
    {
        return view('admin.users', ['users' => User::orderBy('name')->paginate(20)]);
    }

    public function reviews()
    {
        return view('admin.reviews', ['reviews' => RecipeReview::with(['user', 'recipe'])->latest('id')->paginate(20)]);
    }

    public function destroyReview(RecipeReview $review)
    {
        $review->delete();

        return back()->with('ok', 'Ulasan dihapus.');
    }

    public function categories()
    {
        return view('admin.categories', ['categories' => RecipeCategory::orderBy('name')->get()]);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:60|unique:recipe_categories,name']);
        RecipeCategory::create($data + ['slug' => Str::slug($data['name'])]);

        return back()->with('ok', 'Kategori ditambahkan.');
    }

    public function updateCategory(Request $request, RecipeCategory $category)
    {
        // Slug dipertahankan: Meal Planner memakainya untuk waktu makan.
        $category->update($request->validate(['name' => ['required', 'string', 'max:60', Rule::unique('recipe_categories')->ignore($category)]]));

        return back()->with('ok', 'Kategori diperbarui.');
    }

    public function destroyCategory(RecipeCategory $category)
    {
        if (in_array($category->slug, ['sarapan', 'makan-siang', 'makan-malam', 'camilan'])) {
            return back()->withErrors(['name' => 'Kategori waktu makan dipakai Meal Planner dan tidak bisa dihapus.']);
        }
        $category->delete();

        return back()->with('ok', 'Kategori dihapus.');
    }

    public function ingredients()
    {
        return view('admin.ingredients', ['ingredients' => Ingredient::with('unit')->orderBy('name')->paginate(30)]);
    }

    public function ingredientForm(?Ingredient $ingredient = null)
    {
        return view('admin.ingredient-form', [
            'ingredient' => $ingredient ?? new Ingredient,
            'units' => Unit::orderBy('name')->get(),
            'prices' => $ingredient ? $ingredient->prices()->with('unit')->whereNull('user_id')->latest('effective_date')->latest('id')->get() : collect(),
        ]);
    }

    public function saveIngredient(Request $request, ?Ingredient $ingredient = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('ingredients')->ignore($ingredient)],
            'category' => ['required', Rule::in(\App\Http\Controllers\ShoppingController::CATEGORIES)],
            'unit_id' => 'required|exists:units,id', 'grams_per_piece' => 'nullable|numeric|gt:0',
            'animal' => 'nullable|in:daging,hewani', 'is_basic' => 'nullable|boolean',
            'kcal' => 'required|numeric|between:0,950', 'protein' => 'required|numeric|between:0,100', 'carbs' => 'required|numeric|between:0,100',
            'fat' => 'required|numeric|between:0,100', 'fiber' => 'required|numeric|between:0,100', 'nutrition_source' => 'required|string|max:200',
        ]);
        $data['is_basic'] = $request->boolean('is_basic');
        $ingredient ? $ingredient->update($data) : $ingredient = Ingredient::create($data);

        return redirect()->route('admin.ingredients.edit', $ingredient)->with('ok', 'Bahan tersimpan.');
    }

    public function destroyIngredient(Ingredient $ingredient)
    {
        if (DB::table('recipe_ingredients')->where('ingredient_id', $ingredient->id)->exists()) {
            return back()->withErrors(['name' => 'Bahan masih dipakai resep.']);
        }
        $ingredient->delete();

        return redirect()->route('admin.ingredients')->with('ok', 'Bahan dihapus.');
    }

    public function storePrice(Request $request, Ingredient $ingredient)
    {
        $data = $request->validate(['price' => 'required|integer|min:1', 'quantity' => 'required|numeric|gt:0', 'unit_id' => 'required|exists:units,id', 'effective_date' => 'required|date', 'note' => 'nullable|string|max:150']);
        if ($ingredient->grams(1, Unit::find($data['unit_id'])) === null) {
            throw ValidationException::withMessages(['unit_id' => 'Satuan itu tidak bisa dikonversi untuk bahan ini.']);
        }
        $ingredient->prices()->create($data);

        return back()->with('ok', 'Harga referensi ditambahkan.');
    }

    public function destroyPrice(IngredientPrice $price)
    {
        abort_if($price->user_id !== null, 404);
        $price->delete();

        return back()->with('ok', 'Harga dihapus.');
    }

    public function recipes()
    {
        return view('admin.recipes', ['recipes' => Recipe::orderBy('title')->paginate(30)]);
    }

    public function recipeForm(?Recipe $recipe = null)
    {
        return view('admin.recipe-form', [
            'recipe' => $recipe?->load(['items', 'steps', 'categories']) ?? new Recipe(['base_servings' => 2, 'difficulty' => 'Mudah']),
            'categories' => RecipeCategory::orderBy('name')->get(),
            'ingredients' => Ingredient::orderBy('name')->get(),
            'units' => Unit::orderBy('name')->get(),
            'info' => $recipe ? (new RecipeCalc)->perServing($recipe->load(['items.ingredient', 'items.unit'])) : null,
        ]);
    }

    public function saveRecipe(Request $request, ?Recipe $recipe = null)
    {
        $data = $request->validate([
            'title' => 'required|string|max:120', 'description' => 'nullable|string|max:1000',
            'prep_minutes' => 'required|integer|between:0,600', 'cook_minutes' => 'required|integer|between:0,600',
            'difficulty' => 'required|in:Mudah,Sedang,Sulit', 'base_servings' => 'required|integer|between:1,50',
            'tips' => 'nullable|string|max:1000', 'photo' => 'nullable|image|max:2048', 'photo_credit' => 'nullable|string|max:250',
        ]);
        $extra = $request->validate([
            'categories' => 'required|array', 'categories.*' => 'exists:recipe_categories,id',
            'items' => 'required|array', 'items.*.ingredient_id' => 'nullable|exists:ingredients,id',
            'items.*.quantity' => 'nullable|required_with:items.*.ingredient_id|numeric|gt:0',
            'items.*.unit_id' => 'nullable|required_with:items.*.ingredient_id|exists:units,id',
            'items.*.is_optional' => 'nullable|boolean', 'steps' => 'required|string|max:5000',
        ]);
        $items = collect($extra['items'])->filter(fn ($i) => ! empty($i['ingredient_id']));
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'Isi minimal satu bahan.']);
        }
        if ($request->hasFile('photo')) {
            $name = Str::random(24).'.'.$request->file('photo')->extension();
            $request->file('photo')->move(public_path('uploads/recipes'), $name);
            $data['photo'] = "uploads/recipes/$name";
        } else {
            unset($data['photo']);
        }

        DB::transaction(function () use (&$recipe, $data, $extra, $items) {
            if ($recipe) {
                $recipe->update($data);
            } else {
                $slug = Str::slug($data['title']) ?: Str::random(8);
                if (Recipe::withTrashed()->where('slug', $slug)->exists()) {
                    $slug .= '-'.Str::lower(Str::random(4));
                }
                $recipe = Recipe::create($data + ['slug' => $slug]);
            }
            $recipe->categories()->sync($extra['categories']);
            $recipe->items()->delete();
            $recipe->items()->createMany($items->map(fn ($i) => ['ingredient_id' => $i['ingredient_id'], 'quantity' => $i['quantity'], 'unit_id' => $i['unit_id'], 'is_optional' => ! empty($i['is_optional'])])->values()->all());
            $recipe->steps()->delete();
            foreach (array_values(array_filter(array_map('trim', preg_split('/\R/', $extra['steps'])))) as $n => $text) {
                $recipe->steps()->create(['step_number' => $n + 1, 'instruction' => $text]);
            }
        });

        return redirect()->route('admin.recipes.edit', $recipe->id)->with('ok', 'Resep tersimpan.');
    }

    public function destroyRecipe(Recipe $recipe)
    {
        $recipe->delete(); // soft delete: riwayat pengguna tetap utuh

        return redirect()->route('admin.recipes')->with('ok', 'Resep dihapus.');
    }
}
