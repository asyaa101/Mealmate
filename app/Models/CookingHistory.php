<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Input selalu lewat data tervalidasi di controller.
class CookingHistory extends Model
{
    protected $guarded = [];

    protected $table = 'cooking_history';
    protected $casts = ['cooked_at' => 'date'];

    public function recipe() { return $this->belongsTo(Recipe::class)->withTrashed(); }
}
