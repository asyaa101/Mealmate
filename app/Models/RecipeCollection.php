<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Input selalu lewat data tervalidasi di controller.
class RecipeCollection extends Model
{
    protected $guarded = [];

    public function savedRecipes() { return $this->belongsToMany(SavedRecipe::class, 'collection_recipe'); }
}
