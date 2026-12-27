<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Konversi Siswa SMP - SPMB SMA Alfa Ali-Masykur</title>
    <link rel="stylesheet" href="{{ asset('css/registration.css') }}">
</head>
<body class="form-page">
    <main class="auth-card">
        <a class="back-link" href="{{ route('home') }}">Kembali ke beranda</a>
        <p class="eyebrow">KONVERSI SMP → SMA</p>
        <h1>Konfirmasi nama peserta</h1>
        <p>Data akan diambil dari pendaftaran SMP terverifikasi. Masuk dengan email akun SMP dan ketik nama peserta persis seperti yang terdaftar.</p>
        @if ($errors->any())<div class="form-alert" role="alert">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('registration.conversion.store') }}" class="form-grid">
            @csrf
            <input type="hidden" name="token" value="{{ old('token', $token) }}">
            <label>Nama lengkap peserta<input type="text" name="full_name" value="{{ old('full_name') }}" autocomplete="name" required></label>
            <button class="primary-button" type="submit">Konfirmasi dan konversi</button>
        </form>
        <p class="section-note">Tautan ini hanya berlaku satu kali. Setelah konversi, unggah dokumen SMA yang masih diperlukan melalui dashboard.</p>
    </main>
</body>
</html>
