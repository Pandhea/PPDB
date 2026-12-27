<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat Akun - SPMB SMP Alfa Ali-Masykur</title>
    <link rel="stylesheet" href="{{ asset('css/registration.css') }}">
</head>
<body class="form-page">
    <main class="auth-card">
        <a class="back-link" href="{{ route('home') }}">Kembali ke beranda</a>
        <p class="eyebrow">SPMB SMP ALFA ALI-MASYKUR</p>
        <h1>Buat akun pendaftar</h1>
        <p>Akun ini digunakan untuk mengirim formulir dan memantau proses pendaftaran.</p>
        @if ($errors->any())
            <div class="form-alert" role="alert">{{ $errors->first() }}</div>
        @endif
        <form method="post" action="/daftar-akun" class="form-grid">
            @csrf
            <label>Nama orang tua / wali
                <input type="text" name="name" value="{{ old('name') }}" autocomplete="name" required>
            </label>
            <label>Email
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
            </label>
            <label>Nomor WhatsApp
                <input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" required>
            </label>
            <label>Kata sandi (minimal 8 karakter)
                <input type="password" name="password" autocomplete="new-password" required>
            </label>
            <label>Ulangi kata sandi
                <input type="password" name="password_confirmation" autocomplete="new-password" required>
            </label>
            <button class="primary-button" type="submit">Buat akun</button>
        </form>
        <p class="auth-switch">Sudah punya akun? <a href="{{ route('account.login') }}">Masuk</a></p>
    </main>
</body>
</html>
