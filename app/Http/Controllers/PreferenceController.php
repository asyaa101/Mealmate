<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PreferenceController extends Controller
{
    public const DIETS = ['balanced' => 'Seimbang', 'high_protein' => 'Tinggi protein', 'low_calorie' => 'Rendah kalori', 'low_carb' => 'Rendah karbohidrat', 'vegetarian' => 'Vegetarian', 'plant_based' => 'Nabati'];

    public function edit(Request $request)
    {
        return view('preferences', [
            'pref' => $request->user()->preference,
            'excluded' => $request->user()->excluded->keyBy('id'),
            'ingredients' => Ingredient::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'diet_type' => ['required', Rule::in(array_keys(self::DIETS))],
            'family_size' => 'required|integer|between:1,30', 'servings' => 'required|integer|between:1,30',
            'cook_frequency' => 'required|integer|between:1,6', 'food_preference' => 'nullable|string|max:100',
            'daily_budget' => 'nullable|integer|min:0', 'sex' => 'nullable|in:pria,wanita', 'age' => 'nullable|integer|between:18,100',
            'weight' => 'nullable|numeric|between:30,300', 'height' => 'nullable|numeric|between:100,250',
            'activity_level' => 'nullable|in:1.2,1.375,1.55,1.725',
        ]);
        $lists = $request->validate(['alergi' => 'array', 'alergi.*' => 'exists:ingredients,id', 'tidak_suka' => 'array', 'tidak_suka.*' => 'exists:ingredients,id']);

        $request->user()->preference()->updateOrCreate([], $data);
        $sync = [];
        foreach ($lists['tidak_suka'] ?? [] as $id) {
            $sync[$id] = ['reason' => 'tidak suka'];
        }
        foreach ($lists['alergi'] ?? [] as $id) {
            $sync[$id] = ['reason' => 'alergi'];
        }
        $request->user()->excluded()->sync($sync);

        return back()->with('ok', 'Preferensi tersimpan.');
    }
}
