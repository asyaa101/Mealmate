<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\RecipeCategory;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Aman dijalankan ulang: data yang sudah ada tidak ditimpa. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['g' => ['berat', 1], 'kg' => ['berat', 1000], 'ml' => ['volume', 1], 'liter' => ['volume', 1000], 'sdm' => ['volume', 15], 'sdt' => ['volume', 5], 'gelas' => ['volume', 240]] as $name => [$type, $base]) {
            Unit::firstOrCreate(['name' => $name], ['type' => $type, 'to_base' => $base]);
        }
        foreach (['butir', 'buah', 'siung', 'potong', 'ekor', 'papan', 'ikat', 'batang', 'lembar', 'ruas'] as $name) {
            Unit::firstOrCreate(['name' => $name], ['type' => 'buah']);
        }
        $units = Unit::all()->keyBy('name');

        // PowerShell dapat menambahkan BOM di awal file.
        $rows = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents(__DIR__.'/data/ingredients.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($rows as $row) {
            $ingredient = Ingredient::withTrashed()->firstOrCreate(['name' => $row['name']], [
                'category' => $row['category'], 'unit_id' => $units[$row['unit']]->id, 'grams_per_piece' => $row['gpp'] ?: null,
                'animal' => $row['animal'] ?: null, 'is_basic' => $row['basic'],
                'kcal' => $row['kcal'], 'protein' => $row['protein'], 'carbs' => $row['carbs'], 'fat' => $row['fat'], 'fiber' => $row['fiber'],
                'nutrition_source' => 'USDA FoodData Central SR Legacy, FDC ID '.$row['fdc'],
            ]);
            if ($ingredient->wasRecentlyCreated) {
                $ingredient->prices()->create(['price' => $row['price'], 'quantity' => 1, 'unit_id' => $units['kg']->id, 'effective_date' => today(), 'note' => 'Contoh awal, belum disurvei']);
            }
        }
        $ingredients = Ingredient::withTrashed()->get()->keyBy('name');

        $categories = [];
        foreach (['P' => 'Sarapan', 'S' => 'Makan siang', 'M' => 'Makan malam', 'C' => 'Camilan', 'D' => 'Dessert', 'N' => 'Minuman', 'T' => 'Masakan tradisional', 'I' => 'Masakan internasional'] as $code => $name) {
            $categories[$code] = RecipeCategory::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id;
        }

        $commons = 'https://commons.wikimedia.org/wiki/File:';
        $credits = [
            'ayam-goreng' => "Irhanz, CC BY-SA 4.0 {$commons}Ayam_goreng_kalasan,_sleman.jpg",
            'bubur-ayam' => "Afrogindahood, CC BY-SA 4.0 {$commons}Bubur_Ayam_Cianjur_style.jpg",
            'capcay' => "Kontributor Wikimedia Commons, CC BY-SA 3.0 {$commons}Cap_Cai.JPG",
            'ikan-goreng-sambal' => "Marito10, CC BY-SA 4.0 {$commons}Ikan_Goreng_Khas_Parapat_Sumatra_Utara.jpg",
            'oat-pisang' => "Shisma, CC BY 4.0 {$commons}Banana_oatmeal_2.jpg",
            'pepes-ikan' => "Gunawan Kartapranata, CC BY-SA 3.0 {$commons}Pepes_ikan_emas_(pais_lauk_mas)_Sunda.jpg",
            'roti-telur' => "David Gossow, CC BY-SA 4.0 {$commons}Egg_Sandwich.jpg",
            'sayur-bayam' => "Midori, CC BY 3.0 {$commons}Sayur_bening_bayam_jagung.JPG",
        ];

        // judul|kategori|siap|masak|kesulitan|bahan (untuk 2 porsi)|langkah dipisah ~|tips
        $recipes = <<<'TXT'
Telur dadar|PSM|5|8|Mudah|Telur 3 butir, Bawang merah 3 butir, Daun bawang 1 batang, Beras 100 g, Minyak sawit 1 sdm, Garam 1 sdt|Iris bawang merah dan daun bawang.~Kocok telur dengan irisan dan garam.~Goreng sampai kedua sisi matang, sajikan dengan nasi.|Api sedang agar bagian dalam matang tanpa gosong.
Nasi goreng|PM|10|10|Mudah|Beras 150 g, Telur 2 butir, Bawang merah 4 butir, Bawang putih 2 siung, Kecap asin 1 sdm, Gula 1 sdt, Cabai 2 buah, Minyak sawit 2 sdm|Masak beras menjadi nasi, dinginkan.~Tumis bawang dan cabai.~Masukkan telur, orak-arik.~Masukkan nasi, kecap, dan gula, aduk rata.|Nasi sisa semalam hasilnya tidak lembek.
Bubur ayam|PT|10|45|Sedang|Beras 120 g, Ayam 1 potong, Daun bawang 1 batang, Bawang putih 2 siung, Jahe 1 ruas, Garam 1 sdt, Air 1 liter|Masak beras dengan banyak air sampai lembut.~Rebus ayam dengan bawang putih dan jahe.~Suwir ayam, sajikan di atas bubur dengan daun bawang.|Aduk sesekali agar tidak lengket.
Roti telur|PI|5|5|Mudah|Roti tawar 4 lembar, Telur 2 butir, Tomat 1 buah, Minyak sawit 1 sdm|Ceplok atau dadar telur.~Iris tomat.~Susun di antara dua lembar roti.|Panggang roti sebentar agar renyah.
Oat pisang|PCI|2|5|Mudah|Oat 100 g, Susu cair 1 gelas, Pisang 2 buah|Masak oat dengan susu 3 sampai 5 menit.~Tuang ke mangkuk dan beri irisan pisang.|Tambahkan air bila terlalu kental.
Pecel|PST|15|10|Sedang|Bayam 1 ikat, Kacang panjang 1 ikat, Tauge 100 g, Kacang tanah 80 g, Cabai 3 buah, Gula 1 sdm, Garam 1 sdt, Beras 120 g|Rebus sayuran sebentar.~Sangrai kacang lalu haluskan dengan cabai, gula, dan garam.~Encerkan dengan air panas, siram ke sayuran.~Sajikan dengan nasi.|Jangan merebus sayur terlalu lama.
Sayur sop|SMT|10|20|Mudah|Wortel 2 buah, Kentang 2 buah, Kol 200 g, Daun bawang 2 batang, Bawang putih 3 siung, Garam 1 sdt, Air 1 liter|Didihkan air, tumis bawang putih lalu masukkan.~Masak wortel dan kentang sampai empuk.~Tambahkan kol dan daun bawang.|Masukkan kol paling akhir.
Sop ayam|SM|10|35|Mudah|Ayam 2 potong, Wortel 2 buah, Kentang 1 buah, Daun bawang 1 batang, Bawang putih 3 siung, Garam 1 sdt, Air 1 liter, Beras 120 g|Rebus ayam sampai kaldunya keluar.~Tumis bawang putih, masukkan ke panci.~Tambahkan wortel dan kentang, masak sampai empuk.|Buang busa agar kuah bening.
Ayam goreng|SMT|15|35|Mudah|Ayam 2 potong, Bawang putih 3 siung, Kunyit bubuk 1 sdt, Ketumbar 1 sdt, Garam 1 sdt, Minyak sawit 3 sdm, Beras 120 g|Haluskan bawang dan bumbu.~Ungkep ayam dengan sedikit air sampai meresap.~Goreng sampai kuning keemasan.|Diamkan sebentar sebelum digoreng.
Ayam kecap|SM|10|25|Mudah|Ayam 2 potong, Kecap asin 2 sdm, Gula 2 sdm, Bawang merah 4 butir, Bawang putih 2 siung, Tomat 1 buah, Minyak sawit 1 sdm, Beras 120 g|Tumis bawang sampai harum.~Masukkan ayam sampai berubah warna.~Tambahkan kecap, gula, tomat, dan air, masak sampai kental.|Kecilkan api di akhir.
Ikan goreng sambal|SMT|15|20|Sedang|Ikan nila 2 ekor, Cabai 6 buah, Tomat 1 buah, Bawang merah 5 butir, Jeruk nipis 1 buah, Garam 1 sdt, Minyak sawit 3 sdm, Beras 120 g|Lumuri ikan dengan jeruk nipis dan garam.~Goreng sampai matang.~Ulek cabai, tomat, dan bawang, tumis sebentar.|Keringkan ikan sebelum digoreng.
Pepes ikan|SMT|20|30|Sedang|Ikan nila 2 ekor, Kunyit bubuk 1 sdt, Kemangi 1 ikat, Cabai 3 buah, Bawang merah 5 butir, Garam 1 sdt, Beras 120 g|Haluskan bumbu.~Balur ikan, beri kemangi.~Bungkus daun pisang lalu kukus 30 menit.|Panggang sebentar setelah dikukus agar harum.
Tumis kangkung|SM|5|5|Mudah|Kangkung 1 ikat, Bawang putih 2 siung, Bawang merah 3 butir, Cabai 2 buah, Minyak sawit 1 sdm, Garam 1 sdt|Siangi kangkung.~Tumis bumbu sampai harum.~Masukkan kangkung, masak cepat dengan api besar.|Masak sebentar agar tetap hijau.
Sayur bayam|PSMT|5|10|Mudah|Bayam 1 ikat, Jagung manis 1 buah, Bawang merah 3 butir, Garam 1 sdt, Air 800 ml|Didihkan air dengan bawang.~Masukkan jagung sampai empuk.~Masukkan bayam sebentar lalu angkat.|Sebaiknya langsung dihabiskan.
Sayur asem|SMT|15|25|Mudah|Kacang panjang 1 ikat, Jagung manis 1 buah, Labu siam 1 buah, Asam jawa 20 g, Cabai 2 buah, Gula 1 sdm, Garam 1 sdt, Air 1 liter|Didihkan air dengan asam dan bumbu.~Masak jagung dan labu siam.~Tambahkan kacang panjang sampai matang.|Koreksi rasa di akhir.
Capcay|SMI|15|10|Mudah|Wortel 1 buah, Kol 150 g, Sawi 1 ikat, Kembang kol 150 g, Bakso 6 buah, Bawang putih 3 siung, Minyak sawit 1 sdm, Garam 1 sdt|Tumis bawang putih.~Masukkan bakso dan wortel.~Tambahkan sayuran lain dan sedikit air, masak sebentar.|Sayuran keras dimasukkan lebih dulu.
Tempe orek|SMT|10|15|Mudah|Tempe 1 papan, Kecap asin 1 sdm, Gula 1 sdm, Bawang merah 4 butir, Bawang putih 2 siung, Cabai 2 buah, Minyak sawit 2 sdm, Beras 120 g|Potong tempe kecil dan goreng sebentar.~Tumis bumbu.~Campur tempe, kecap, dan gula.|Tahan lebih lama bila digoreng kering.
Tahu tempe bacem|SMT|10|40|Mudah|Tahu 4 potong, Tempe 1 papan, Kecap asin 1 sdm, Gula 2 sdm, Ketumbar 1 sdt, Bawang merah 4 butir, Minyak sawit 2 sdm, Beras 120 g|Haluskan bumbu.~Ungkep tahu dan tempe sampai air habis.~Goreng sebentar.|Ungkep dengan api kecil.
Tahu telur|PSMT|10|10|Mudah|Tahu 4 potong, Telur 2 butir, Tauge 80 g, Kecap asin 1 sdm, Gula 1 sdm, Kacang tanah 40 g, Minyak sawit 2 sdm|Potong tahu, campur dengan kocokan telur.~Goreng sampai matang.~Siram saus kacang kecap dan beri tauge.|Gunakan wajan anti lengket.
Gado-gado|SMT|20|20|Sedang|Tahu 2 potong, Telur 2 butir, Kol 150 g, Tauge 100 g, Kacang tanah 80 g, Gula 1 sdm, Garam 1 sdt, Kentang 2 buah|Rebus sayur, telur, dan kentang.~Goreng tahu.~Haluskan kacang menjadi saus, siram.|Saus bisa disimpan di kulkas.
Soto ayam|PSMT|20|40|Sedang|Ayam 2 potong, Kunyit bubuk 1 sdt, Serai 2 batang, Bawang putih 4 siung, Tauge 80 g, Daun bawang 1 batang, Garam 1 sdt, Air 1 liter, Beras 120 g|Rebus ayam dengan serai.~Tumis bumbu dan masukkan ke kuah.~Suwir ayam, sajikan dengan tauge.|Perasan jeruk nipis menambah segar.
Tumis udang wortel|SMI|10|10|Mudah|Udang 200 g, Kacang panjang 1 ikat, Wortel 1 buah, Bawang putih 3 siung, Minyak sawit 1 sdm, Garam 1 sdt, Beras 120 g|Bersihkan udang.~Tumis bawang, masukkan udang sampai berubah warna.~Tambahkan sayuran dan sedikit air.|Udang cepat matang.
Tumis daging sawi|SMI|10|10|Mudah|Daging giling 150 g, Sawi 1 ikat, Bawang putih 3 siung, Kecap asin 1 sdm, Minyak sawit 1 sdm, Beras 120 g|Tumis bawang putih dan daging sampai matang.~Tambahkan sawi dan kecap.|Buang lemak berlebih sebelum menambah sayur.
Pisang goreng|CT|10|10|Mudah|Pisang 4 buah, Tepung terigu 80 g, Gula 1 sdm, Minyak sawit 3 sdm, Air 120 ml|Campur tepung, gula, dan air.~Celupkan pisang.~Goreng sampai keemasan.|Pilih pisang matang yang masih padat.
Ubi rebus|CPT|5|30|Mudah|Ubi jalar 2 buah, Air 1 liter|Cuci ubi.~Rebus sampai empuk.|Kulitnya bisa dimakan bila bersih.
Salad buah susu|CDI|15|0|Mudah|Pepaya 200 g, Melon 200 g, Mangga 1 buah, Susu cair 100 ml|Potong buah dadu.~Campur dan siram susu.|Sajikan dingin.
Bubur kacang hijau|PCDT|10|45|Mudah|Kacang hijau 100 g, Santan 150 ml, Gula 3 sdm, Jahe 1 ruas, Air 800 ml|Rebus kacang hijau sampai pecah.~Tambahkan gula dan jahe.~Tuang santan, aduk sampai mendidih.|Rendam kacang semalam agar cepat empuk.
Jus alpukat|NCD|10|0|Mudah|Alpukat 1 buah, Susu cair 1 gelas, Gula 1 sdm|Keruk alpukat.~Blender dengan susu dan gula.|Tambahkan es batu bila suka.
Es teh jeruk nipis|N|5|5|Mudah|Teh seduh 2 gelas, Jeruk nipis 1 buah, Gula 2 sdm|Larutkan gula dalam teh hangat.~Beri perasan jeruk nipis, dinginkan.|Kurangi gula sesuai selera.
TXT;

        foreach (preg_split('/\R/', trim($recipes)) as $line) {
            [$title, $codes, $prep, $cook, $difficulty, $items, $steps, $tips] = explode('|', $line);
            $slug = Str::slug($title);
            if (Recipe::withTrashed()->where('slug', $slug)->exists()) {
                continue;
            }
            $hasPhoto = is_file(public_path("uploads/recipes/$slug.jpg"));
            $recipe = Recipe::create([
                'title' => $title, 'slug' => $slug, 'description' => "$title rumahan untuk 2 porsi.",
                'photo' => $hasPhoto ? "uploads/recipes/$slug.jpg" : null, 'photo_credit' => $hasPhoto ? ($credits[$slug] ?? null) : null,
                'prep_minutes' => $prep, 'cook_minutes' => $cook, 'difficulty' => $difficulty, 'base_servings' => 2, 'tips' => $tips,
            ]);
            $recipe->categories()->sync(array_map(fn ($c) => $categories[$c], str_split($codes)));
            foreach (explode(', ', $items) as $item) {
                preg_match('/^(.+) ([\d.]+) (\S+)$/', $item, $m);
                $recipe->items()->create(['ingredient_id' => $ingredients[$m[1]]->id, 'quantity' => $m[2], 'unit_id' => $units[$m[3]]->id, 'is_optional' => $ingredients[$m[1]]->is_basic]);
            }
            foreach (explode('~', $steps) as $i => $step) {
                $recipe->steps()->create(['step_number' => $i + 1, 'instruction' => $step]);
            }
        }
    }
}
