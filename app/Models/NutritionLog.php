<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Input selalu lewat data tervalidasi di controller.
class NutritionLog extends Model
{
    protected $guarded = [];

    protected $casts = ['date' => 'date'];
}
