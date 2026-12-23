<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Input selalu lewat data tervalidasi di controller.
class Ingredient extends Model
{
    protected $guarded = [];

    use \Illuminate\Database\Eloquent\SoftDeletes;

    public function unit() { return $this->belongsTo(Unit::class); }
    public function prices() { return $this->hasMany(IngredientPrice::class); }

    /** Ubah jumlah ke gram; null bila satuan tidak bisa dikonversi. */
    public function grams(float $qty, ?Unit $unit): ?float
    {
        if (! $unit) {
            return null;
        }
        if ($unit->type === 'buah') {
            return $this->grams_per_piece > 0 ? $qty * $this->grams_per_piece : null;
        }

        return $qty * $unit->to_base; // volume dianggap 1 ml = 1 g
    }
}
