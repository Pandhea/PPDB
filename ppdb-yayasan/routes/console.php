<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('foundation:make-admin {email}', function (string $email) {
    $user = User::firstOrNew(['email' => $email]);
    $user->name = $this->ask('Nama admin yayasan', $user->name);
    $password = $this->secret('Kata sandi admin (minimal 12 karakter)');

    if ($password === null || mb_strlen($password) < 12) {
        $this->error('Kata sandi harus berisi minimal 12 karakter.');

        return 1;
    }

    $user->password = $password;
    $user->role = 'foundation_admin';
    $user->save();
    $this->info("Admin yayasan {$email} siap digunakan.");

    return 0;
})->purpose('Buat atau perbarui akun admin yayasan');
