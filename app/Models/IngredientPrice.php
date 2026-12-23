<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Input selalu lewat data tervalidasi di controller.
class IngredientPrice extends Model
{
    protected $guarded = [];

    protected $casts = ['effective_date' => 'date'];
    public function ingredient() { return $this->belongsTo(Ingredient::class); }
    public function unit() { return $this->belongsTo(Unit::class); }
}
