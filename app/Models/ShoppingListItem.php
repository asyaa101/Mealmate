<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Input selalu lewat data tervalidasi di controller.
class ShoppingListItem extends Model
{
    protected $guarded = [];

    public function ingredient() { return $this->belongsTo(Ingredient::class)->withTrashed(); }
    public function unit() { return $this->belongsTo(Unit::class); }
}
