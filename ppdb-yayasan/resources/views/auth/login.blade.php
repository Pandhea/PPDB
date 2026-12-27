<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Dashboard Yayasan Alfa Ali-Masykur</title>
    <link rel="stylesheet" href="{{ asset('css/foundation.css') }}">
</head>
<body class="login-page">
    <main class="login-card">
        <p class="eyebrow">YAYASAN ALFA ALI-MASYKUR</p>
        <h1>Dashboard SPMB</h1>
        <p>Masuk untuk melihat ringkasan penerimaan SMP dan SMA.</p>
        @if ($errors->any())<div class="alert" role="alert">{{ $errors->first() }}</div>@endif
        <form method="post" action="/masuk">
            @csrf
            <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label>
            <label>Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
            <button type="submit">Masuk ke dashboard</button>
        </form>
    </main>
</body>
</html>
