<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jalur & Aturan - Admin SPMB SMP</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
    <header class="admin-topbar"><a class="brand" href="{{ route('admin.dashboard') }}">ALFA <span>ADMIN SMP</span></a><nav><a href="{{ route('admin.dashboard') }}">Pendaftar</a><form method="post" action="{{ route('account.logout') }}">@csrf<button>Keluar</button></form></nav></header>
    <main class="admin-shell">
        <a class="subtle-link" href="{{ route('admin.dashboard') }}">← Kembali ke pendaftar</a>
        <p class="eyebrow">KONFIGURASI PENERIMAAN</p><h1>Jalur dan kuota</h1>
        @if (session('status'))<div class="notice notice-success">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="notice notice-error">{{ $errors->first() }}</div>@endif
        <p class="policy-note">Buat dan aktifkan hanya jalur yang sudah disetujui sekolah. Bobot aturan harus berjumlah 100. Ranking adalah draft, tidak menetapkan kelulusan otomatis.</p>
        <section class="pathway-card">
            <h2>Tambah jalur</h2>
            <form method="post" action="{{ route('admin.pathways.store') }}" class="pathway-form">
                @csrf
                <label>Nama jalur<input name="name" value="{{ old('name') }}" required maxlength="100"></label>
                <label>Kode unik<input name="code" value="{{ old('code') }}" required maxlength="50" pattern="[A-Za-z0-9_-]+"></label>
                <label>Kuota (kosongkan jika belum ditetapkan)<input type="number" name="quota" min="0" value="{{ old('quota') }}"></label>
                <label class="check"><input type="checkbox" name="requires_test" value="1"> Memerlukan tes masuk</label>
                <label class="check"><input type="checkbox" name="active" value="1"> Buka untuk pendaftaran</label>
                <label class="wide">Aturan ranking JSON (opsional)<textarea name="rules_json" rows="4" placeholder='{"weights":{"test_score":100}}'></textarea><small>Komponen yang tersedia: test_score dan report_card_average. Contoh placeholder bukan aturan resmi.</small></label>
                <button type="submit">Simpan jalur</button>
            </form>
        </section>
        <h2>Jalur tersedia</h2>
        @forelse ($pathways as $pathway)
            <section class="pathway-card">
                <form method="post" action="{{ route('admin.pathways.update', $pathway) }}" class="pathway-form">
                    @csrf @method('PATCH')
                    <label>Nama jalur<input name="name" value="{{ $pathway->name }}" required maxlength="100"></label>
                    <label>Kode unik<input name="code" value="{{ $pathway->code }}" required maxlength="50" pattern="[A-Za-z0-9_-]+"></label>
                    <label>Kuota<input type="number" name="quota" min="0" value="{{ $pathway->quota }}"></label>
                    <label class="check"><input type="checkbox" name="requires_test" value="1" @checked($pathway->requires_test)> Memerlukan tes</label>
                    <label class="check"><input type="checkbox" name="active" value="1" @checked($pathway->active)> Aktif</label>
                    <label class="wide">Aturan seleksi JSON<textarea name="rules_json" rows="4">{{ $pathway->rules ? json_encode($pathway->rules, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '' }}</textarea></label>
                    <button type="submit">Perbarui</button>
                </form>
                <form method="post" action="{{ route('admin.pathways.ranking', $pathway) }}" class="ranking-form">
                    @csrf
                    <button type="submit">Hitung draft ranking tahun {{ now()->year }}</button>
                </form>
            </section>
        @empty
            <section class="empty-card">Belum ada jalur. Pendaftaran akan tertutup sampai sekolah mengaktifkan jalur.</section>
        @endforelse
    </main>
</body>
</html>
