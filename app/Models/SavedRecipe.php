<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Input selalu lewat data tervalidasi di controller.
class SavedRecipe extends Model
{
    protected $guarded = [];

    public function recipe() { return $this->belongsTo(Recipe::class)->withTrashed(); }
    public function collections() { return $this->belongsToMany(RecipeCollection::class, 'collection_recipe'); }
}
