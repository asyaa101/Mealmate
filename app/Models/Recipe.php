<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Input selalu lewat data tervalidasi di controller.
class Recipe extends Model
{
    protected $guarded = [];

    use \Illuminate\Database\Eloquent\SoftDeletes;

    public function items() { return $this->hasMany(RecipeIngredient::class); }
    public function steps() { return $this->hasMany(RecipeStep::class)->orderBy('step_number'); }
    public function categories() { return $this->belongsToMany(RecipeCategory::class, 'category_recipe'); }
    public function reviews() { return $this->hasMany(RecipeReview::class); }
}
