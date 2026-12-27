<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin SPMB SMA Alfa Ali-Masykur</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
    <header class="admin-topbar"><a class="brand" href="{{ route('admin.dashboard') }}">ALFA <span>ADMIN SMA</span></a><nav><a href="{{ route('admin.pathways') }}">Jalur & aturan</a><a href="{{ route('registration.dashboard') }}">Dashboard pendaftar</a><form method="post" action="{{ route('account.logout') }}">@csrf<button>Keluar</button></form></nav></header>
    <main class="admin-shell">
        <p class="eyebrow">PANEL ADMIN SEKOLAH</p><h1>Kelola pendaftaran SMA</h1>
        @if (session('status'))<div class="notice notice-success">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="notice notice-error">{{ $errors->first() }}</div>@endif
        <section class="metric-grid">
            <article><span>Total pendaftar</span><strong>{{ $summary['total'] }}</strong></article>
            <article><span>Menunggu verifikasi</span><strong>{{ $summary['pending_documents'] }}</strong></article>
            <article><span>Menunggu pengumuman</span><strong>{{ $summary['awaiting_results'] }}</strong></article>
            <article><span>Pembayaran menunggu</span><strong>{{ $summary['awaiting_payments'] }}</strong></article>
        </section>
        <p class="policy-note">Keputusan kelulusan tidak dihitung otomatis. Pastikan aturan seleksi resmi telah disahkan sebelum admin mengumumkan hasil.</p>
        @forelse ($registrations as $registration)
            <article class="applicant-card">
                <header class="applicant-heading">
                    <div><p class="eyebrow">{{ $registration->registration_number }} · {{ $registration->pathway }}</p><h2>{{ $registration->student?->full_name }}</h2><p>{{ $registration->created_at->format('d-m-Y H:i') }} · Verifikasi {{ $registration->verification_status }} · Seleksi {{ $registration->selection_result }} · Draft skor {{ $registration->final_score ?? '—' }} · Ranking {{ $registration->rank ?? '—' }}</p><p>@if ($registration->whatsapp_url)<a href="{{ $registration->whatsapp_url }}" target="_blank" rel="noopener noreferrer">WhatsApp pendaftar</a> · @endif<a href="mailto:{{ $registration->user?->email }}">Email pendaftar</a></p></div>
                    <a class="subtle-link" href="{{ route('admin.pathways') }}">Atur jalur</a>
                </header>
                <section class="admin-section">
                    <h3>Verifikasi berkas</h3>
                    @foreach ($registration->documents as $document)
                        <form class="inline-review" method="post" action="{{ route('admin.documents.verify', $document) }}">
                            @csrf @method('PATCH')
                            <a href="{{ route('admin.documents.download', $document) }}">{{ ucwords(str_replace('_', ' ', $document->document_type)) }}</a>
                            <select name="verification_status"><option value="verified" @selected($document->verification_status === 'verified')>Valid</option><option value="rejected" @selected($document->verification_status === 'rejected')>Perlu perbaikan</option></select>
                            <input name="verification_note" value="{{ $document->verification_note }}" placeholder="Catatan untuk berkas">
                            <button type="submit">Simpan</button>
                        </form>
                    @endforeach
                </section>
                <section class="admin-section control-grid">
                    <form method="post" action="{{ route('admin.scores.store', $registration) }}">
                        @csrf<h3>Nilai tes</h3>
                        <label>Nilai tes (0–100)<input type="number" name="score" min="0" max="100" step="0.01" value="{{ $registration->test?->score }}"></label>
                        <label>Rata-rata rapor (0–100)<input type="number" name="report_card_average" min="0" max="100" step="0.01" value="{{ $registration->report_card_average }}"></label>
                        <label>Waktu tes<input type="datetime-local" name="test_at" value="{{ $registration->test?->test_at?->format('Y-m-d\TH:i') }}"></label>
                        <label>Catatan<textarea name="notes" rows="2">{{ $registration->test?->notes }}</textarea></label>
                        <button type="submit">Simpan nilai</button>
                    </form>
                    <form method="post" action="{{ route('admin.announcements.publish', $registration) }}">
                        @csrf<h3>Pengumuman manual</h3>
                        <label>Keputusan
                            <select name="result" required>
                                <option value="">Pilih keputusan</option>
                                <option value="accepted" @selected($registration->selection_result === 'accepted')>Diterima</option>
                                <option value="waitlisted" @selected($registration->selection_result === 'waitlisted')>Daftar tunggu</option>
                                <option value="rejected" @selected($registration->selection_result === 'rejected')>Tidak diterima</option>
                            </select>
                        </label>
                        <label>Pesan untuk peserta<textarea name="message" rows="2">{{ $registration->announcement?->message }}</textarea></label>
                        <button type="submit">Terbitkan hasil resmi</button>
                    </form>
                </section>
                @if ($registration->payment)
                    <section class="admin-section payment-row">
                        <div><h3>Pembayaran daftar ulang</h3><p>Rp {{ number_format($registration->payment->amount ?? 0, 0, ',', '.') }} · {{ $registration->payment->status }}</p><a href="{{ route('admin.payments.download', $registration->payment) }}">Unduh bukti transfer</a></div>
                        <form method="post" action="{{ route('admin.payments.verify', $registration->payment) }}">
                            @csrf @method('PATCH')
                            <select name="status"><option value="verified">Valid</option><option value="rejected">Perlu perbaikan</option></select>
                            <input name="verification_note" placeholder="Catatan pembayaran">
                            <button type="submit">Validasi pembayaran</button>
                        </form>
                    </section>
                @endif
            </article>
        @empty
            <section class="empty-card">Belum ada pendaftar pada sistem.</section>
        @endforelse
        <div class="pagination">{{ $registrations->links() }}</div>
    </main>
</body>
</html>
