<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CollectionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('collection', [
            'saved' => $user->savedRecipes()->with(['recipe', 'collections'])->latest('id')->get(),
            'collections' => $user->collections()->withCount('savedRecipes')->orderBy('name')->get(),
            'history' => $user->cookings()->with('recipe')->latest('cooked_at')->latest('id')->paginate(10),
            'recipes' => Recipe::orderBy('title')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->user()->collections()->create($request->validate(['name' => 'required|string|max:60']));

        return back()->with('ok', 'Koleksi dibuat.');
    }

    public function update(Request $request, int $collection)
    {
        $request->user()->collections()->findOrFail($collection)->update($request->validate(['name' => 'required|string|max:60']));

        return back()->with('ok', 'Koleksi diperbarui.');
    }

    public function destroy(Request $request, int $collection)
    {
        $request->user()->collections()->findOrFail($collection)->delete();

        return back()->with('ok', 'Koleksi dihapus.');
    }

    public function updateSaved(Request $request, int $saved)
    {
        $row = $request->user()->savedRecipes()->findOrFail($saved);
        $data = $request->validate(['personal_note' => 'nullable|string|max:2000', 'collections' => 'array', 'collections.*' => 'integer']);
        $row->update(['personal_note' => $data['personal_note'] ?? null]);
        // Hanya koleksi milik sendiri yang boleh dipasang.
        $row->collections()->sync($request->user()->collections()->whereIn('id', $data['collections'] ?? [])->pluck('id'));

        return back()->with('ok', 'Resep favorit diperbarui.');
    }

    public function destroySaved(Request $request, int $saved)
    {
        $request->user()->savedRecipes()->findOrFail($saved)->delete();

        return back()->with('ok', 'Dihapus dari favorit.');
    }

    /** Catat memasak dan kurangi stok dapur bila diminta. */
    public function cook(Request $request)
    {
        $data = $request->validate($this->rules() + ['recipe_id' => ['required', Rule::exists('recipes', 'id')->whereNull('deleted_at')], 'use_stock' => 'nullable|boolean']);
        $user = $request->user();

        DB::transaction(function () use ($data, $user) {
            $user->cookings()->create(collect($data)->except('use_stock')->all());
            if (empty($data['use_stock'])) {
                return;
            }
            $recipe = Recipe::with(['items.ingredient', 'items.unit'])->findOrFail($data['recipe_id']);
            foreach ($recipe->items as $item) {
                $need = $item->ingredient->grams($item->quantity * $data['servings'] / max(1, $recipe->base_servings), $item->unit);
                // Stok yang paling cepat kedaluwarsa dipakai dulu.
                $stocks = $user->pantry()->with(['ingredient', 'unit'])->where('ingredient_id', $item->ingredient_id)->orderByRaw('expires_at is null')->orderBy('expires_at')->get();
                foreach ($stocks->reject->isExpired() as $stock) {
                    $have = $stock->grams();
                    if (! $need || ! $have) {
                        continue;
                    }
                    $used = min($need, $have);
                    $need -= $used;
                    $stock->update(['quantity' => round($stock->quantity * (1 - $used / $have), 2)]);
                }
            }
        });

        return back()->with('ok', 'Riwayat memasak dicatat.');
    }

    public function updateCooking(Request $request, int $history)
    {
        $request->user()->cookings()->findOrFail($history)->update($request->validate($this->rules()));

        return back()->with('ok', 'Riwayat diperbarui.');
    }

    public function destroyCooking(Request $request, int $history)
    {
        $request->user()->cookings()->findOrFail($history)->delete();

        return back()->with('ok', 'Riwayat dihapus.');
    }

    private function rules(): array
    {
        return ['cooked_at' => 'required|date', 'servings' => 'required|integer|between:1,50', 'rating' => 'nullable|integer|between:1,5', 'note' => 'nullable|string|max:1000'];
    }
}
