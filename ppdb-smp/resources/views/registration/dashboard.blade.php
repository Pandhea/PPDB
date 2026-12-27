<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Pendaftar - SMP Alfa Ali-Masykur</title>
    <link rel="stylesheet" href="{{ asset('css/registration.css') }}">
</head>
<body class="form-page">
    <header class="form-topbar">
        <a class="brand-mark" href="{{ route('home') }}">ALFA <span>SPMB SMP</span></a>
        <div class="topbar-actions">
            <span>{{ auth()->user()->name }}</span>
            <form method="post" action="{{ route('account.logout') }}">@csrf<button class="text-button">Keluar</button></form>
        </div>
    </header>
    <main class="form-shell dashboard-shell">
        <p class="eyebrow">DASHBOARD PENDAFTAR</p>
        <h1>Status pendaftaran</h1>
        @if (session('status'))<div class="success-alert">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="form-alert" role="alert">{{ $errors->first() }}</div>@endif
        @if ($registration)
            <section class="form-section">
                <div class="status-heading">
                    <div><p class="eyebrow">NOMOR PESERTA</p><h2>{{ $registration->registration_number ?? 'Sedang diproses' }}</h2></div>
                    <span class="status-pill">{{ str_replace('_', ' ', ucfirst($registration->status)) }}</span>
                </div>
                <dl class="status-list">
                    <div><dt>Tahun</dt><dd>{{ $registration->academic_year }}</dd></div>
                    <div><dt>Jalur</dt><dd>{{ $registration->pathway }}</dd></div>
                    <div><dt>Verifikasi berkas</dt><dd>{{ ucfirst($registration->verification_status) }}</dd></div>
                    <div><dt>Hasil seleksi</dt><dd>{{ ucfirst($registration->selection_result) }}</dd></div>
                    <div><dt>Draft ranking</dt><dd>{{ $registration->rank ?? 'Belum dihitung' }}</dd></div>
                    <div><dt>Daftar ulang</dt><dd>{{ str_replace('_', ' ', ucfirst($registration->readmission_status)) }}</dd></div>
                </dl>
                <p><a class="primary-button button-link" href="{{ route('registration.receipt') }}">Cetak bukti pendaftaran</a></p>
                <h3>Dokumen</h3>
                <ul class="document-list">
                    @foreach ($registration->documents as $document)
                        <li><span>{{ ucwords(str_replace('_', ' ', $document->document_type)) }}</span><span class="status-pill">{{ ucfirst($document->verification_status) }}</span></li>
                    @endforeach
                </ul>
                @if ($registration->selection_result === 'accepted')
                    <h3>Daftar ulang dan pembayaran</h3>
                    @if ($registration->payment)
                        <p>Status pembayaran: <span class="status-pill">{{ ucfirst($registration->payment->status) }}</span></p>
                        @if ($registration->payment->verification_note)<p class="section-note">{{ $registration->payment->verification_note }}</p>@endif
                    @endif
                    @if ($registration->announcement?->message)
                        <h3>Pesan pengumuman</h3>
                        <p>{{ $registration->announcement->message }}</p>
                    @endif
                    @if (!$registration->payment || $registration->payment->status === 'rejected')
                        <form method="post" action="{{ route('registration.payment') }}" enctype="multipart/form-data" class="form-grid payment-form">
                            @csrf
                            <label>Jumlah transfer (rupiah)<input type="number" name="amount" min="1" required></label>
                            <label>Bukti transfer<input type="file" name="proof" accept=".pdf,.jpg,.jpeg,.png" required></label>
                            <button class="primary-button" type="submit">Kirim bukti pembayaran</button>
                        </form>
                    @endif
                @endif
                @if ($registration->verification_status === 'verified')
                    <h3>Konversi ke SMA Alfa Ali-Masykur</h3>
                    <p class="section-note">Buat tautan sekali pakai. Di aplikasi SMA, masuk dengan email akun ini lalu konfirmasi nama peserta.</p>
                    <form method="post" action="{{ route('registration.conversion-token') }}">
                        @csrf
                        <button class="primary-button" type="submit">Buat tautan konversi 24 jam</button>
                    </form>
                    @if (session('conversion_url'))
                        <label class="conversion-link">Tautan konversi
                            <input type="url" readonly value="{{ session('conversion_url') }}">
                            <a href="{{ session('conversion_url') }}">Buka konversi SMA</a>
                        </label>
                    @endif
                    @error('conversion')<p class="field-error">{{ $message }}</p>@enderror
                @endif
                <p class="section-note">Keputusan kelulusan belum dipublikasikan sampai hasil resmi sekolah diumumkan.</p>
            </section>
        @else
            <section class="form-section empty-state">
                <h2>Formulir belum dikirim</h2>
                <p>Lengkapi formulir dan unggah dokumen untuk mendapatkan nomor pendaftaran.</p>
                <a class="primary-button button-link" href="{{ route('registration.create') }}">Mulai pendaftaran</a>
            </section>
        @endif
    </main>
</body>
</html>
