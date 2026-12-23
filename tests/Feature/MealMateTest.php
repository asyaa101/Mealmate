<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\RecipeCategory;
use App\Models\Unit;
use App\Models\User;
use App\Services\RecipeCalc;
use App\Services\RecipeMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MealMateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(bool $admin = false): User
    {
        $user = User::factory()->create();
        if ($admin) {
            $user->forceFill(['role' => 'admin'])->save();
        }

        return $user;
    }

    private function ing(string $name): Ingredient
    {
        return Ingredient::where('name', $name)->firstOrFail();
    }

    private function unit(string $name): int
    {
        return Unit::where('name', $name)->value('id');
    }

    public function test_lima_dari_enam_bahan_cocok_83_persen(): void
    {
        $recipe = RecipeCalc::recipes()->firstWhere('title', 'Tumis kangkung');
        $recipe = Recipe::create(['title' => 'Uji', 'slug' => 'uji', 'prep_minutes' => 1, 'cook_minutes' => 1, 'difficulty' => 'Mudah', 'base_servings' => 1]);
        $ids = [];
        foreach (['Telur', 'Ayam', 'Wortel', 'Beras', 'Bawang putih', 'Kol'] as $name) {
            $ids[] = $this->ing($name)->id;
            $recipe->items()->create(['ingredient_id' => end($ids), 'quantity' => 1, 'unit_id' => $this->unit('g')]);
        }
        $result = RecipeMatcher::match(collect([$recipe->load('items.ingredient')]), array_slice($ids, 0, 5))->first();

        $this->assertSame(83.33, $result['percent']);
        $this->assertSame(['Kol'], $result['missing']);
    }

    public function test_belanja_mengurangi_stok_dan_selesai_menambah_stok(): void
    {
        $user = $this->user();
        $user->pantry()->create(['ingredient_id' => $this->ing('Telur')->id, 'quantity' => 2, 'unit_id' => $this->unit('butir')]);
        $recipe = Recipe::where('slug', 'telur-dadar')->first(); // 3 butir untuk 2 porsi

        $this->actingAs($user)->post('/belanja', ['recipes' => [$recipe->id], 'servings' => 4])->assertRedirect();
        $list = $user->shoppingLists()->first();
        $egg = $list->items()->where('ingredient_id', $this->ing('Telur')->id)->first();
        $this->assertEquals(4, $egg->quantity); // butuh 6, ada 2
        $this->assertEquals(6600, $egg->estimated_price); // 4 x 55 g x Rp30/g

        $this->put("/belanja/{$list->id}/item/{$egg->id}", ['toggle' => 1]);
        $this->post("/belanja/{$list->id}/selesai")->assertRedirect();
        $this->assertEquals(6, $user->pantry()->where('ingredient_id', $egg->ingredient_id)->first()->quantity);
    }

    public function test_menu_otomatis_7_dan_30_hari_serta_sisa_budget(): void
    {
        $user = $this->user();
        foreach ([7, 30] as $days) {
            $this->actingAs($user)->post('/planner/otomatis', ['start' => today()->toDateString(), 'days' => $days, 'servings' => 2, 'kcal' => 2000, 'meals' => ['sarapan', 'makan-siang', 'makan-malam']])->assertSessionHasNoErrors();
            $this->assertSame($days * 3, $user->mealPlans()->latest('id')->first()->items()->count());
        }
        $this->post('/budget', ['period' => 'mingguan', 'amount' => 1000, 'start_date' => today()->toDateString()]);
        $this->get('/budget')->assertOk()->assertSee('Melebihi anggaran')->assertSee('Sisa Rp-');
    }

    public function test_alergi_dan_vegetarian_dipatuhi(): void
    {
        $user = $this->user();
        $this->actingAs($user)->put('/preferensi', ['diet_type' => 'vegetarian', 'family_size' => 1, 'servings' => 1, 'cook_frequency' => 3, 'alergi' => [$this->ing('Kacang tanah')->id]])->assertSessionHasNoErrors();
        $this->post('/planner/otomatis', ['start' => today()->toDateString(), 'days' => 7, 'servings' => 1, 'kcal' => 1800, 'meals' => ['sarapan', 'makan-siang']])->assertSessionHasNoErrors();
        foreach ($user->mealPlans()->first()->items()->with('recipe.items.ingredient')->get() as $item) {
            foreach ($item->recipe->items as $i) {
                $this->assertNotSame('daging', $i->ingredient->animal);
                $this->assertNotSame('Kacang tanah', $i->ingredient->name);
            }
        }
    }

    public function test_semua_halaman_dan_form_utama_berjalan(): void
    {
        $user = $this->user(true);
        $this->actingAs($user);
        $recipe = Recipe::where('slug', 'capcay')->first();
        $today = today()->toDateString();

        $this->post('/resep/capcay/simpan', ['personal_note' => 'enak'])->assertSessionHasNoErrors();
        $this->post('/resep/capcay/ulasan', ['rating' => 5, 'comment' => 'mantap'])->assertSessionHasNoErrors();
        $this->post('/koleksi', ['name' => 'Favorit rumah'])->assertSessionHasNoErrors();
        $this->put('/favorit/'.$user->savedRecipes()->value('id'), ['collections' => [$user->collections()->value('id')]])->assertSessionHasNoErrors();
        $this->post('/dapur', ['ingredient_id' => $this->ing('Wortel')->id, 'quantity' => 1, 'unit_id' => $this->unit('buah'), 'expires_at' => today()->addDay()->toDateString(), 'min_quantity' => 2])->assertSessionHasNoErrors();
        $this->post('/planner', ['recipe_id' => $recipe->id, 'date' => $today, 'meal_type' => 'makan-siang', 'servings' => 2])->assertSessionHasNoErrors();
        $this->post('/planner/salin', ['date' => today()->addDay()->toDateString()])->assertSessionHasNoErrors();
        $this->post('/riwayat', ['recipe_id' => $recipe->id, 'cooked_at' => $today, 'servings' => 2, 'use_stock' => 1])->assertSessionHasNoErrors();
        $this->assertEquals(0, $user->pantry()->value('quantity'));
        $this->post('/nutrisi', ['date' => $today, 'recipe_id' => $recipe->id, 'servings' => 1])->assertSessionHasNoErrors();
        $this->post('/nutrisi', ['date' => $today, 'ingredient_id' => $this->ing('Pisang')->id, 'grams' => 100])->assertSessionHasNoErrors();
        $this->post('/budget', ['period' => 'harian', 'amount' => 100000, 'start_date' => $today]);
        $this->post('/budget/harga', ['ingredient_id' => $this->ing('Wortel')->id, 'price' => 20000, 'quantity' => 1, 'unit_id' => $this->unit('kg')])->assertSessionHasNoErrors();
        $this->post('/budget/'.$user->budgets()->value('id').'/menu')->assertSessionHasNoErrors();
        $this->post('/belanja', ['from' => $today, 'to' => $today])->assertSessionHasNoErrors();
        $list = $user->shoppingLists()->value('id');
        $this->post("/belanja/$list/item", ['name' => 'Sabun', 'quantity' => 1, 'unit_id' => $this->unit('buah'), 'category' => 'Lainnya'])->assertSessionHasNoErrors();

        $pages = ['/', '/dashboard', '/resep', '/resep?kategori=sarapan&waktu=30&harga=50000&kalori=900', '/resep/capcay', '/cari-bahan?ketik=telur,wortel,xyz&urut=expiring&pantry=1',
            '/planner', '/planner?tampilan=harian', '/planner?tampilan=bulanan', '/belanja', "/belanja/$list", '/budget', '/dapur', '/koleksi', '/nutrisi', '/preferensi', '/profile',
            '/admin', '/admin/pengguna', '/admin/ulasan', '/admin/kategori', '/admin/bahan', '/admin/bahan/baru', '/admin/bahan/'.$this->ing('Telur')->id, '/admin/resep', '/admin/resep/baru', "/admin/resep/{$recipe->id}"];
        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }
    }

    public function test_tamu_bisa_melihat_resep(): void
    {
        $this->get('/resep')->assertOk();
        $this->get('/resep/capcay')->assertOk()->assertSee('USDA');
    }

    public function test_data_pengguna_lain_tidak_bisa_diakses(): void
    {
        $owner = $this->user();
        $stock = $owner->pantry()->create(['ingredient_id' => $this->ing('Telur')->id, 'quantity' => 2, 'unit_id' => $this->unit('butir')]);
        $list = $owner->shoppingLists()->create(['name' => 'rahasia']);
        $budget = $owner->budgets()->create(['period' => 'harian', 'amount' => 5000, 'start_date' => today(), 'end_date' => today()]);

        $this->actingAs($this->user());
        $this->get("/belanja/{$list->id}")->assertNotFound();
        $this->delete("/dapur/{$stock->id}")->assertNotFound();
        $this->delete("/budget/{$budget->id}")->assertNotFound();
    }

    public function test_admin_mengelola_resep_bahan_dan_harga(): void
    {
        $this->actingAs($this->user(true));
        $this->post('/admin/bahan', ['name' => 'Jamur', 'category' => 'Sayuran', 'unit_id' => $this->unit('g'), 'kcal' => 22, 'protein' => 3, 'carbs' => 3, 'fat' => 0, 'fiber' => 1])->assertSessionHasErrors('nutrition_source');
        $this->post('/admin/bahan', ['name' => 'Jamur', 'category' => 'Sayuran', 'unit_id' => $this->unit('g'), 'kcal' => 22, 'protein' => 3, 'carbs' => 3, 'fat' => 0, 'fiber' => 1, 'nutrition_source' => 'uji'])->assertSessionHasNoErrors();
        $id = $this->ing('Jamur')->id;
        $this->post("/admin/bahan/$id/harga", ['price' => 40000, 'quantity' => 1, 'unit_id' => $this->unit('kg'), 'effective_date' => today()->toDateString()])->assertSessionHasNoErrors();
        $data = ['title' => 'Tumis jamur', 'prep_minutes' => 5, 'cook_minutes' => 5, 'difficulty' => 'Mudah', 'base_servings' => 1,
            'categories' => [RecipeCategory::first()->id], 'items' => [['ingredient_id' => $id, 'quantity' => 100, 'unit_id' => $this->unit('g')]], 'steps' => "Tumis.\nSajikan."];
        $this->post('/admin/resep', $data)->assertSessionHasNoErrors();
        $recipe = Recipe::where('slug', 'tumis-jamur')->firstOrFail();
        $this->assertEquals(4000, (new RecipeCalc)->perServing($recipe->load('items.ingredient', 'items.unit'))['cost']);
        $this->put("/admin/resep/{$recipe->id}", ['title' => 'Jamur saja'] + $data)->assertSessionHasNoErrors();
        $this->delete("/admin/bahan/$id")->assertSessionHasErrors();
        $this->delete("/admin/resep/{$recipe->id}");
        $this->assertSoftDeleted($recipe);
    }
}
