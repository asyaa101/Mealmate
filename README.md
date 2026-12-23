# MealMate

Aplikasi web untuk merencanakan menu makan, mengelola bahan di dapur, dan mengatur belanja serta anggaran masak. Dibuat dengan Laravel.

## Fitur

- **Resep**: daftar dan detail resep, simpan favorit, beri ulasan.
- **Cari dari bahan**: rekomendasi resep berdasarkan bahan yang kamu punya.
- **Meal planner**: susun menu harian, bisa dibuat otomatis sesuai preferensi, anggaran, dan target kalori.
- **Daftar belanja**: dihitung dari kebutuhan resep dikurangi stok dapur.
- **Dapur**: catat stok bahan.
- **Budget**: atur anggaran dan harga bahan.
- **Nutrisi**: catat asupan harian.
- **Koleksi**: kelompokkan resep favorit dan catat riwayat memasak.
- **Admin**: kelola resep, bahan, harga, kategori, ulasan, dan pengguna.

## Teknologi

- PHP 8.3 dan Laravel 13
- Blade, Tailwind CSS, Alpine.js, Chart.js, Vite
- SQLite (bawaan `.env.example`) atau MySQL

## Cara menjalankan

Butuh PHP 8.3+, Composer, dan Node.js.

```bash
git clone https://github.com/asyaa101/Mealmate.git
cd Mealmate
composer setup
php artisan db:seed
php artisan serve
```

Lalu buka http://127.0.0.1:8000.

Kalau mau pakai MySQL, buat database `mealmate`, lalu ubah `DB_CONNECTION` dan `DB_*` di `.env` sebelum menjalankan `php artisan migrate` dan `php artisan db:seed`.

### Akun admin

Seeder tidak membuat akun. Daftar lewat aplikasi, lalu jadikan admin:

```bash
php artisan tinker --execute="App\Models\User::where('email', 'emailkamu@contoh.com')->update(['role' => 'admin']);"
```

## Catatan data

- Data gizi bahan bersumber dari USDA FoodData Central (SR Legacy).
- Harga bahan hanya contoh awal, belum disurvei.
- Foto resep berasal dari Wikimedia Commons berlisensi Creative Commons. Nama pembuat dan lisensinya tercatat di `database/seeders/DatabaseSeeder.php`.
