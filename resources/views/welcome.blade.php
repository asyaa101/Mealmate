<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MealMate</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream text-forest flex items-center justify-center p-6">
    <main class="text-center max-w-xl">
        <h1 class="text-5xl font-bold">MealMate</h1>
        <p class="mt-4 text-lg">Temukan resep, susun menu, dan atur belanja sesuai anggaran.</p>
        <div class="mt-8 flex gap-3 justify-center">
            @auth
                <a href="{{ route('dashboard') }}" class="px-6 py-3 rounded-full bg-forest text-white">Buka Dashboard</a>
            @else
                <a href="{{ route('register') }}" class="px-6 py-3 rounded-full bg-forest text-white">Daftar</a>
                <a href="{{ route('login') }}" class="px-6 py-3 rounded-full border border-forest">Masuk</a>
                <a href="{{ route('recipes.index') }}" class="px-6 py-3 rounded-full border border-forest">Lihat resep</a>
            @endauth
        </div>
    </main>
</body>
</html>
