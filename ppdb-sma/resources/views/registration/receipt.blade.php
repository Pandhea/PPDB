<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bukti Pendaftaran {{ $registration->registration_number }}</title>
    <link rel="stylesheet" href="{{ asset('css/registration.css') }}">
</head>
<body class="form-page">
    <main class="form-shell">
        <section class="form-section receipt-card">
            <p class="eyebrow">BUKTI PENDAFTARAN · SMA ALFA ALI-MASYKUR</p>
            <h1>{{ $registration->registration_number }}</h1>
            <p>Dokumen ini merupakan bukti bahwa formulir pendaftaran telah dikirim.</p>
            <dl class="status-list">
                <div><dt>Nama peserta</dt><dd>{{ $registration->student?->full_name }}</dd></div>
                <div><dt>Tahun</dt><dd>{{ $registration->academic_year }}</dd></div>
                <div><dt>Jalur</dt><dd>{{ $registration->pathway }}</dd></div>
                <div><dt>Tanggal dikirim</dt><dd>{{ $registration->created_at->format('d-m-Y H:i') }}</dd></div>
                <div><dt>Status</dt><dd>{{ ucfirst($registration->status) }}</dd></div>
            </dl>
            <p class="section-note">Bukti ini bukan pengumuman kelulusan. Simpan nomor peserta untuk memantau status pendaftaran.</p>
            <button class="primary-button no-print" onclick="window.print()">Cetak / Simpan PDF</button>
            <a class="back-link no-print" href="{{ route('registration.dashboard') }}">Kembali ke dashboard</a>
        </section>
    </main>
</body>
</html>
