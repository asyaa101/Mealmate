<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function preference() { return $this->hasOne(UserPreference::class)->withDefault(['diet_type' => 'balanced', 'family_size' => 1, 'servings' => 1, 'cook_frequency' => 3]); }
    public function excluded() { return $this->belongsToMany(Ingredient::class, 'user_excluded_ingredients')->withPivot('reason')->withTimestamps(); }
    public function savedRecipes() { return $this->hasMany(SavedRecipe::class); }
    public function collections() { return $this->hasMany(RecipeCollection::class); }
    public function pantry() { return $this->hasMany(PantryItem::class); }
    public function mealPlans() { return $this->hasMany(MealPlan::class); }
    public function shoppingLists() { return $this->hasMany(ShoppingList::class); }
    public function budgets() { return $this->hasMany(BudgetPlan::class); }
    public function nutritionLogs() { return $this->hasMany(NutritionLog::class); }
    public function cookings() { return $this->hasMany(CookingHistory::class); }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
