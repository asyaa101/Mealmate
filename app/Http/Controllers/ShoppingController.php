<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\MealPlanItem;
use App\Models\Recipe;
use App\Models\Unit;
use App\Services\RecipeCalc;
use App\Services\ShoppingBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ShoppingController extends Controller
{
    public const CATEGORIES = ['Sayuran', 'Protein', 'Bumbu & Rempah', 'Buah', 'Karbohidrat', 'Produk Susu', 'Lainnya'];

    public function index(Request $request)
    {
        return view('shopping.index', [
            'lists' => $request->user()->shoppingLists()->withCount('items')->withSum('items', 'estimated_price')->latest('id')->paginate(10),
            'recipes' => Recipe::orderBy('title')->get(),
        ]);
    }

    public function store(Request $request, ShoppingBuilder $builder)
    {
        $data = $request->validate([
            'recipes' => 'array', 'recipes.*' => 'integer', 'servings' => 'nullable|integer|between:1,50',
            'from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from', 'name' => 'nullable|string|max:100',
        ]);
        $wanted = [];
        $planId = null;
        if (! empty($data['from']) && ! empty($data['to'])) {
            $items = MealPlanItem::whereHas('plan', fn ($q) => $q->where('user_id', $request->user()->id))
                ->whereDate('date', '>=', $data['from'])->whereDate('date', '<=', $data['to'])
                ->with(['recipe.items.ingredient.unit', 'recipe.items.unit'])->get();
            $planId = $items->first()?->meal_plan_id;
            foreach ($items as $i) {
                $wanted[] = [$i->recipe, $i->servings];
            }
        }
        foreach (Recipe::with(['items.ingredient.unit', 'items.unit'])->findMany($data['recipes'] ?? []) as $recipe) {
            $wanted[] = [$recipe, $data['servings'] ?? $recipe->base_servings];
        }
        if (! $wanted) {
            return back()->withErrors(['recipes' => 'Pilih resep, atau rentang tanggal yang sudah punya menu.']);
        }
        $list = $builder->build($request->user(), $wanted, $data['name'] ?? 'Belanja '.now()->format('d-m-Y H:i'), $planId);

        return redirect()->route('shopping.show', $list->id)->with('ok', 'Daftar belanja dibuat (stok dapur sudah dikurangkan).');
    }

    public function show(Request $request, int $list)
    {
        $list = $this->find($request, $list)->load(['items.ingredient', 'items.unit']);

        return view('shopping.show', [
            'list' => $list,
            'groups' => $list->items->groupBy('category'),
            'units' => Unit::orderBy('name')->get(),
            'ingredients' => Ingredient::orderBy('name')->get(),
        ]);
    }

    public function destroy(Request $request, int $list)
    {
        $this->find($request, $list)->delete();

        return redirect()->route('shopping.index')->with('ok', 'Daftar belanja dihapus.');
    }

    public function addItem(Request $request, int $list)
    {
        $list = $this->find($request, $list);
        $data = $request->validate([
            'name' => 'required|string|max:100', 'quantity' => 'required|numeric|gt:0|max:100000',
            'unit_id' => 'required|exists:units,id', 'category' => ['required', Rule::in(self::CATEGORIES)],
        ]);
        $ing = Ingredient::where('name', $data['name'])->first();
        $list->items()->create([
            'ingredient_id' => $ing?->id, 'custom_name' => $ing ? null : $data['name'],
            'quantity' => $data['quantity'], 'unit_id' => $data['unit_id'], 'category' => $ing->category ?? $data['category'],
            'estimated_price' => $this->estimate($request, $ing, $data['quantity'], (int) $data['unit_id']),
        ]);

        return back()->with('ok', 'Barang ditambahkan.');
    }

    public function updateItem(Request $request, int $list, int $item)
    {
        $item = $this->find($request, $list)->items()->findOrFail($item);
        if ($request->has('toggle')) {
            $item->update(['is_checked' => ! $item->is_checked]);

            return back();
        }
        $data = $request->validate(['quantity' => 'required|numeric|gt:0|max:100000', 'unit_id' => 'required|exists:units,id', 'estimated_price' => 'nullable|integer|min:0']);
        // Jika jumlah/satuan berubah, hitung ulang harga; selain itu pakai harga yang diketik.
        if ($item->ingredient && ((float) $data['quantity'] !== (float) $item->quantity || (int) $data['unit_id'] !== $item->unit_id)) {
            $data['estimated_price'] = $this->estimate($request, $item->ingredient, $data['quantity'], (int) $data['unit_id']);
        }
        $item->update($data);

        return back()->with('ok', 'Barang diperbarui.');
    }

    public function removeItem(Request $request, int $list, int $item)
    {
        $this->find($request, $list)->items()->findOrFail($item)->delete();

        return back()->with('ok', 'Barang dihapus.');
    }

    /** Selesai belanja: barang yang dicentang masuk ke stok dapur. */
    public function complete(Request $request, int $list)
    {
        $list = $this->find($request, $list);
        abort_if($list->status === 'selesai', 409);
        DB::transaction(function () use ($request, $list) {
            foreach ($list->items()->where('is_checked', true)->whereNotNull('ingredient_id')->get() as $item) {
                $stock = $request->user()->pantry()->where('ingredient_id', $item->ingredient_id)->where('unit_id', $item->unit_id)
                    ->where(fn ($q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', today()))->first();
                $stock
                    ? $stock->update(['quantity' => $stock->quantity + $item->quantity, 'purchased_at' => today()])
                    : $request->user()->pantry()->create(['ingredient_id' => $item->ingredient_id, 'unit_id' => $item->unit_id, 'quantity' => $item->quantity, 'purchased_at' => today()]);
            }
            $list->update(['status' => 'selesai', 'completed_at' => now()]);
        });

        return back()->with('ok', 'Belanja selesai. Barang yang dicentang masuk ke Dapur Saya.');
    }

    private function find(Request $request, int $id)
    {
        return $request->user()->shoppingLists()->findOrFail($id);
    }

    private function estimate(Request $request, ?Ingredient $ing, float $qty, int $unitId): ?int
    {
        $grams = $ing?->grams($qty, Unit::find($unitId));
        $ppg = $ing ? (new RecipeCalc($request->user()))->pricePerGram($ing->id) : null;

        return $grams !== null && $ppg !== null ? (int) round($grams * $ppg) : null;
    }
}
