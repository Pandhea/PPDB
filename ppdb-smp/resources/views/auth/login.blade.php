<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - SPMB SMP Alfa Ali-Masykur</title>
    <link rel="stylesheet" href="{{ asset('css/registration.css') }}">
</head>
<body class="form-page">
    <main class="auth-card">
        <a class="back-link" href="{{ route('home') }}">Kembali ke beranda</a>
        <p class="eyebrow">SPMB SMP ALFA ALI-MASYKUR</p>
        <h1>Masuk ke akun</h1>
        <p>Gunakan akun pendaftar untuk melanjutkan atau memantau pendaftaran.</p>
        @if ($errors->any())
            <div class="form-alert" role="alert">{{ $errors->first() }}</div>
        @endif
        <form method="post" action="/masuk" class="form-grid">
            @csrf
            <label>Email
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
            </label>
            <label>Kata sandi
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <label class="check-row"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
            <button class="primary-button" type="submit">Masuk</button>
        </form>
        <p class="auth-switch">Belum punya akun? <a href="{{ route('account.register') }}">Daftar akun</a></p>
    </main>
</body>
</html>
