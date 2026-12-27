<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Yayasan - SPMB Alfa Ali-Masykur</title>
    <link rel="stylesheet" href="{{ asset('css/foundation.css') }}">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('dashboard') }}">ALFA <span>YAYASAN</span></a>
        <div class="topbar-right"><span>{{ auth()->user()->name }}</span><form method="post" action="{{ route('account.logout') }}">@csrf<button class="logout-button">Keluar</button></form></div>
    </header>
    <main class="page-shell">
        <div class="page-heading"><div><p class="eyebrow">RINGKASAN PENERIMAAN</p><h1>Dashboard yayasan</h1><p>Pantau pendaftaran dari dua sekolah tanpa mencampur basis data sekolah.</p></div><span class="year-badge">Tahun {{ now()->year }}</span></div>
        <section class="summary-grid" aria-label="Ringkasan setiap sekolah">
            @foreach ($summary as $school)
                <article class="summary-card">
                    <p class="eyebrow">{{ $school['name'] }}</p>
                    <strong>{{ number_format($school['total']) }}</strong><span>Total pendaftar</span>
                    <div class="summary-meta"><span>Menunggu berkas: <b>{{ $school['awaiting_verification'] }}</b></span><span>Hasil diumumkan: <b>{{ $school['announced'] }}</b></span></div>
                </article>
            @endforeach
        </section>
        <section class="table-card">
            <div class="table-heading"><div><p class="eyebrow">PEMANTAUAN LINTAS SEKOLAH</p><h2>Pendaftaran terbaru</h2></div><span class="muted">Maksimal 20 data terbaru</span></div>
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Sekolah</th><th>Nomor peserta</th><th>Nama</th><th>Jalur</th><th>Berkas</th><th>Hasil</th></tr></thead>
                    <tbody>
                        @forelse ($registrations as $registration)
                            <tr>
                                <td>{{ $registration->school_name }}</td>
                                <td>{{ $registration->registration_number }}</td>
                                <td>{{ $registration->full_name }}</td>
                                <td>{{ $registration->pathway }}</td>
                                <td><span class="status">{{ ucfirst($registration->verification_status) }}</span></td>
                                <td><span class="status">{{ ucfirst($registration->selection_result) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">Belum ada pendaftaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="footnote">Hasil seleksi hanya ditampilkan setelah diumumkan resmi oleh sekolah.</p>
        </section>
    </main>
</body>
</html>
