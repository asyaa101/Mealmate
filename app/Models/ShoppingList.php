<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Input selalu lewat data tervalidasi di controller.
class ShoppingList extends Model
{
    protected $guarded = [];

    protected $casts = ['completed_at' => 'datetime'];

    public function items() { return $this->hasMany(ShoppingListItem::class); }
}
