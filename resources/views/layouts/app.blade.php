<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-cream text-gray-800 min-h-screen">
    @include('layouts.navigation')
    <div class="lg:pl-60">
        @isset($header)
            <header class="bg-white border-b border-beige"><div class="max-w-7xl mx-auto py-4 px-4 sm:px-6 lg:px-8">{{ $header }}</div></header>
        @endisset
        <main>
            @if (session('ok') || $errors->any())
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4" role="status">
                    @if (session('ok'))<p class="rounded-lg bg-sage/30 text-forest p-3">{{ session('ok') }}</p>@endif
                    @if ($errors->any())<ul class="rounded-lg bg-red-100 text-red-800 p-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
</body>
</html>
