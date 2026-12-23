<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('mealmate:admin {email}', function (string $email) {
    $user = \App\Models\User::where('email', $email)->first();
    if (! $user) {
        $this->error('Pengguna tidak ditemukan. Daftar dulu lewat website.');

        return 1;
    }
    $user->forceFill(['role' => 'admin'])->save();
    $this->info($user->name.' sekarang admin.');
})->purpose('Jadikan pengguna terdaftar sebagai admin');
