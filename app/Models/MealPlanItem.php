<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Input selalu lewat data tervalidasi di controller.
class MealPlanItem extends Model
{
    protected $guarded = [];

    protected $casts = ['date' => 'date'];

    public function recipe() { return $this->belongsTo(Recipe::class)->withTrashed(); }
    public function plan() { return $this->belongsTo(MealPlan::class, 'meal_plan_id'); }
}
