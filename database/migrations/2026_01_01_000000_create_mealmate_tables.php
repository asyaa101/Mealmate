<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $make = function (string $name, Closure $columns) {
            Schema::create($name, function (Blueprint $t) use ($columns) {
                $t->id();
                $columns($t);
                $t->timestamps();
            });
        };
        $owner = fn (Blueprint $t) => $t->foreignId('user_id')->constrained()->cascadeOnDelete();
        $ref = fn (Blueprint $t, string $col, ?string $table = null) => $t->foreignId($col)->constrained($table)->cascadeOnDelete();
        $optional = fn (Blueprint $t, string $col, ?string $table = null) => $t->foreignId($col)->nullable()->constrained($table)->nullOnDelete();

        Schema::table('users', fn (Blueprint $t) => $t->string('photo')->nullable());

        $make('units', function ($t) {
            $t->string('name')->unique();
            $t->string('type'); // berat | volume | buah
            $t->decimal('to_base', 10, 2)->default(1);
        });
        $make('ingredients', function ($t) use ($optional) {
            $t->string('name')->unique();
            $t->string('category');
            $optional($t, 'unit_id', 'units');
            $t->decimal('grams_per_piece', 10, 2)->nullable();
            $t->string('animal')->nullable(); // daging | hewani
            $t->boolean('is_basic')->default(false);
            foreach (['kcal', 'protein', 'carbs', 'fat', 'fiber'] as $n) {
                $t->decimal($n, 8, 2)->default(0); // per 100 g
            }
            $t->string('nutrition_source');
            $t->softDeletes();
        });
        $make('ingredient_prices', function ($t) use ($ref, $optional) {
            $ref($t, 'ingredient_id');
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $t->unsignedInteger('price');
            $t->decimal('quantity', 10, 2);
            $optional($t, 'unit_id', 'units');
            $t->date('effective_date');
            $t->string('note')->nullable();
        });
        $make('recipes', function ($t) {
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->string('photo')->nullable();
            $t->string('photo_credit')->nullable();
            $t->unsignedInteger('prep_minutes');
            $t->unsignedInteger('cook_minutes');
            $t->string('difficulty');
            $t->unsignedInteger('base_servings');
            $t->text('tips')->nullable();
            $t->softDeletes();
        });
        $make('recipe_categories', function ($t) {
            $t->string('name')->unique();
            $t->string('slug')->unique();
        });
        Schema::create('category_recipe', function (Blueprint $t) use ($ref) {
            $ref($t, 'recipe_id');
            $ref($t, 'recipe_category_id');
            $t->primary(['recipe_id', 'recipe_category_id']);
        });
        $make('recipe_ingredients', function ($t) use ($ref, $optional) {
            $ref($t, 'recipe_id');
            $ref($t, 'ingredient_id');
            $t->decimal('quantity', 10, 2);
            $optional($t, 'unit_id', 'units');
            $t->boolean('is_optional')->default(false);
        });
        $make('recipe_steps', function ($t) use ($ref) {
            $ref($t, 'recipe_id');
            $t->unsignedInteger('step_number');
            $t->text('instruction');
        });
        $make('user_preferences', function ($t) {
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('diet_type')->default('balanced');
            $t->unsignedInteger('family_size')->default(1);
            $t->unsignedInteger('servings')->default(1);
            $t->unsignedInteger('cook_frequency')->default(3);
            $t->string('food_preference')->nullable();
            $t->unsignedInteger('daily_budget')->nullable();
            $t->string('sex')->nullable();
            $t->unsignedInteger('age')->nullable();
            $t->decimal('weight', 5, 1)->nullable();
            $t->decimal('height', 5, 1)->nullable();
            $t->decimal('activity_level', 4, 3)->nullable();
        });
        $make('user_excluded_ingredients', function ($t) use ($owner, $ref) {
            $owner($t);
            $ref($t, 'ingredient_id');
            $t->string('reason'); // alergi | tidak suka
            $t->unique(['user_id', 'ingredient_id']);
        });
        $make('saved_recipes', function ($t) use ($owner, $ref) {
            $owner($t);
            $ref($t, 'recipe_id');
            $t->boolean('is_favorite')->default(true);
            $t->text('personal_note')->nullable();
            $t->unique(['user_id', 'recipe_id']);
        });
        $make('recipe_collections', function ($t) use ($owner) {
            $owner($t);
            $t->string('name');
        });
        Schema::create('collection_recipe', function (Blueprint $t) use ($ref) {
            $ref($t, 'recipe_collection_id');
            $ref($t, 'saved_recipe_id');
            $t->primary(['recipe_collection_id', 'saved_recipe_id']);
        });
        $make('pantry_items', function ($t) use ($owner, $ref, $optional) {
            $owner($t);
            $ref($t, 'ingredient_id');
            $t->decimal('quantity', 10, 2);
            $optional($t, 'unit_id', 'units');
            $t->decimal('min_quantity', 10, 2)->nullable();
            $t->date('purchased_at')->nullable();
            $t->date('expires_at')->nullable();
        });
        $make('meal_plans', function ($t) use ($owner) {
            $owner($t);
            $t->string('name');
            $t->string('period');
            $t->date('start_date');
            $t->date('end_date');
        });
        $make('meal_plan_items', function ($t) use ($ref) {
            $ref($t, 'meal_plan_id');
            $ref($t, 'recipe_id');
            $t->date('date');
            $t->string('meal_type');
            $t->unsignedInteger('servings');
        });
        $make('shopping_lists', function ($t) use ($owner, $optional) {
            $owner($t);
            $optional($t, 'meal_plan_id');
            $t->string('name');
            $t->string('status')->default('aktif');
            $t->timestamp('completed_at')->nullable();
        });
        $make('shopping_list_items', function ($t) use ($ref, $optional) {
            $ref($t, 'shopping_list_id');
            $optional($t, 'ingredient_id');
            $t->string('custom_name')->nullable();
            $t->string('category')->default('Lainnya');
            $t->decimal('quantity', 10, 2);
            $optional($t, 'unit_id', 'units');
            $t->unsignedInteger('estimated_price')->nullable();
            $t->boolean('is_checked')->default(false);
        });
        $make('budget_plans', function ($t) use ($owner, $optional) {
            $owner($t);
            $t->string('period');
            $t->unsignedInteger('amount');
            $t->date('start_date');
            $t->date('end_date');
            $optional($t, 'meal_plan_id');
        });
        $make('nutrition_logs', function ($t) use ($owner, $optional) {
            $owner($t);
            $optional($t, 'recipe_id');
            $t->string('food_name');
            $t->date('date');
            $t->decimal('servings', 6, 2)->default(1);
            foreach (['kcal', 'protein', 'carbs', 'fat', 'fiber'] as $n) {
                $t->decimal($n, 8, 2)->default(0);
            }
        });
        $make('cooking_history', function ($t) use ($owner, $ref) {
            $owner($t);
            $ref($t, 'recipe_id');
            $t->date('cooked_at');
            $t->unsignedInteger('servings');
            $t->unsignedTinyInteger('rating')->nullable();
            $t->text('note')->nullable();
        });
        $make('recipe_reviews', function ($t) use ($owner, $ref) {
            $owner($t);
            $ref($t, 'recipe_id');
            $t->unsignedTinyInteger('rating');
            $t->text('comment')->nullable();
            $t->unique(['user_id', 'recipe_id']);
        });
    }

    public function down(): void
    {
        foreach (['recipe_reviews', 'cooking_history', 'nutrition_logs', 'budget_plans', 'shopping_list_items', 'shopping_lists',
            'meal_plan_items', 'meal_plans', 'pantry_items', 'collection_recipe', 'recipe_collections', 'saved_recipes',
            'user_excluded_ingredients', 'user_preferences', 'recipe_steps', 'recipe_ingredients', 'category_recipe',
            'recipe_categories', 'recipes', 'ingredient_prices', 'ingredients', 'units'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('photo'));
    }
};
