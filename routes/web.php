<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinderController;
use App\Http\Controllers\NutritionController;
use App\Http\Controllers\PantryController;
use App\Http\Controllers\PlannerController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\ShoppingController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');
Route::get('/resep', [RecipeController::class, 'index'])->name('recipes.index');
Route::get('/resep/{recipe:slug}', [RecipeController::class, 'show'])->name('recipes.show');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/preferensi', [PreferenceController::class, 'edit'])->name('preferences.edit');
    Route::put('/preferensi', [PreferenceController::class, 'update'])->name('preferences.update');

    Route::controller(RecipeController::class)->group(function () {
        Route::post('/resep/{recipe:slug}/simpan', 'save')->name('recipes.save');
        Route::delete('/resep/{recipe:slug}/simpan', 'unsave')->name('recipes.unsave');
        Route::post('/resep/{recipe:slug}/ulasan', 'review')->name('recipes.review');
        Route::delete('/resep/{recipe:slug}/ulasan', 'unreview')->name('recipes.unreview');
    });

    Route::get('/cari-bahan', [FinderController::class, 'index'])->name('finder');

    Route::controller(PlannerController::class)->group(function () {
        Route::get('/planner', 'index')->name('planner');
        Route::post('/planner', 'store')->name('planner.store');
        Route::post('/planner/otomatis', 'generate')->name('planner.generate');
        Route::post('/planner/salin', 'copy')->name('planner.copy');
        Route::put('/planner/{item}', 'update')->name('planner.update');
        Route::delete('/planner/{item}', 'destroy')->name('planner.destroy');
    });

    Route::controller(ShoppingController::class)->group(function () {
        Route::get('/belanja', 'index')->name('shopping.index');
        Route::post('/belanja', 'store')->name('shopping.store');
        Route::get('/belanja/{list}', 'show')->name('shopping.show');
        Route::delete('/belanja/{list}', 'destroy')->name('shopping.destroy');
        Route::post('/belanja/{list}/item', 'addItem')->name('shopping.items.store');
        Route::put('/belanja/{list}/item/{item}', 'updateItem')->name('shopping.items.update');
        Route::delete('/belanja/{list}/item/{item}', 'removeItem')->name('shopping.items.destroy');
        Route::post('/belanja/{list}/selesai', 'complete')->name('shopping.complete');
    });

    Route::controller(BudgetController::class)->group(function () {
        Route::get('/budget', 'index')->name('budget');
        Route::post('/budget', 'store')->name('budget.store');
        Route::post('/budget/harga', 'price')->name('budget.price');
        Route::delete('/budget/harga/{price}', 'removePrice')->name('budget.price.destroy');
        Route::post('/budget/{budget}/menu', 'generate')->name('budget.generate');
        Route::put('/budget/{budget}', 'update')->name('budget.update');
        Route::delete('/budget/{budget}', 'destroy')->name('budget.destroy');
    });

    Route::resource('dapur', PantryController::class)->only(['index', 'store', 'update', 'destroy'])->names('pantry')->parameters(['dapur' => 'item']);

    Route::controller(CollectionController::class)->group(function () {
        Route::get('/koleksi', 'index')->name('collection');
        Route::post('/koleksi', 'store')->name('collection.store');
        Route::put('/koleksi/{collection}', 'update')->name('collection.update');
        Route::delete('/koleksi/{collection}', 'destroy')->name('collection.destroy');
        Route::put('/favorit/{saved}', 'updateSaved')->name('saved.update');
        Route::delete('/favorit/{saved}', 'destroySaved')->name('saved.destroy');
        Route::post('/riwayat', 'cook')->name('history.store');
        Route::put('/riwayat/{history}', 'updateCooking')->name('history.update');
        Route::delete('/riwayat/{history}', 'destroyCooking')->name('history.destroy');
    });

    Route::controller(NutritionController::class)->group(function () {
        Route::get('/nutrisi', 'index')->name('nutrition');
        Route::post('/nutrisi', 'store')->name('nutrition.store');
        Route::put('/nutrisi/{log}', 'update')->name('nutrition.update');
        Route::delete('/nutrisi/{log}', 'destroy')->name('nutrition.destroy');
    });
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->controller(AdminController::class)->group(function () {
    Route::get('/', 'dashboard')->name('dashboard');
    Route::get('/pengguna', 'users')->name('users');
    Route::get('/ulasan', 'reviews')->name('reviews');
    Route::delete('/ulasan/{review}', 'destroyReview')->name('reviews.destroy');

    Route::get('/kategori', 'categories')->name('categories');
    Route::post('/kategori', 'storeCategory')->name('categories.store');
    Route::put('/kategori/{category}', 'updateCategory')->name('categories.update');
    Route::delete('/kategori/{category}', 'destroyCategory')->name('categories.destroy');

    Route::get('/bahan', 'ingredients')->name('ingredients');
    Route::get('/bahan/baru', 'ingredientForm')->name('ingredients.create');
    Route::post('/bahan', 'saveIngredient')->name('ingredients.store');
    Route::get('/bahan/{ingredient}', 'ingredientForm')->name('ingredients.edit');
    Route::put('/bahan/{ingredient}', 'saveIngredient')->name('ingredients.update');
    Route::delete('/bahan/{ingredient}', 'destroyIngredient')->name('ingredients.destroy');
    Route::post('/bahan/{ingredient}/harga', 'storePrice')->name('prices.store');
    Route::delete('/harga/{price}', 'destroyPrice')->name('prices.destroy');

    Route::get('/resep', 'recipes')->name('recipes');
    Route::get('/resep/baru', 'recipeForm')->name('recipes.create');
    Route::post('/resep', 'saveRecipe')->name('recipes.store');
    Route::get('/resep/{recipe}', 'recipeForm')->name('recipes.edit');
    Route::put('/resep/{recipe}', 'saveRecipe')->name('recipes.update');
    Route::delete('/resep/{recipe}', 'destroyRecipe')->name('recipes.destroy');
});

require __DIR__.'/auth.php';
