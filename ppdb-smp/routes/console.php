<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ppdb:make-admin {email}', function (string $email) {
    $user = User::firstOrNew(['email' => $email]);
    $user->name = $this->ask('Nama admin', $user->name);
    $user->phone = $this->ask('Nomor telepon (opsional)', $user->phone);
    $password = $this->secret('Kata sandi admin (minimal 12 karakter)');

    if ($password === null || mb_strlen($password) < 12) {
        $this->error('Kata sandi harus berisi minimal 12 karakter.');

        return 1;
    }

    $user->password = $password;
    $user->role = 'school_admin';
    $user->save();
    $this->info("Admin sekolah {$email} siap digunakan.");

    return 0;
})->purpose('Buat atau perbarui akun admin sekolah');
