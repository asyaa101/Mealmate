<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PantryController extends Controller
{
    public function index(Request $request)
    {
        return view('pantry', [
            'items' => $request->user()->pantry()->with(['ingredient', 'unit'])->get()->sortBy('ingredient.name'),
            'ingredients' => Ingredient::orderBy('name')->get(),
            'units' => Unit::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->user()->pantry()->create($this->data($request, ['ingredient_id' => ['required', Rule::exists('ingredients', 'id')->whereNull('deleted_at')]]));

        return back()->with('ok', 'Bahan ditambahkan.');
    }

    public function update(Request $request, int $item)
    {
        $stock = $request->user()->pantry()->findOrFail($item);
        $stock->update($this->data($request, [], $stock->ingredient_id));

        return back()->with('ok', 'Stok diperbarui.');
    }

    public function destroy(Request $request, int $item)
    {
        $request->user()->pantry()->findOrFail($item)->delete();

        return back()->with('ok', 'Bahan dihapus.');
    }

    private function data(Request $request, array $extra, ?int $ingredientId = null): array
    {
        $data = $request->validate($extra + [
            'quantity' => 'required|numeric|min:0|max:100000', 'unit_id' => 'required|exists:units,id',
            'min_quantity' => 'nullable|numeric|min:0', 'purchased_at' => 'nullable|date', 'expires_at' => 'nullable|date',
        ]);
        $ing = Ingredient::withTrashed()->findOrFail($ingredientId ?? $data['ingredient_id']);
        if ($ing->grams(1, Unit::find($data['unit_id'])) === null) {
            throw ValidationException::withMessages(['unit_id' => "Satuan itu tidak bisa dipakai untuk {$ing->name}. Gunakan g atau {$ing->unit?->name}."]);
        }

        return $data;
    }
}
