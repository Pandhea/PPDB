<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Formulir Pendaftaran - SMP Alfa Ali-Masykur</title>
    <link rel="stylesheet" href="{{ asset('css/registration.css') }}">
</head>
<body class="form-page">
    <header class="form-topbar">
        <a class="brand-mark" href="{{ route('home') }}">ALFA <span>SPMB SMP</span></a>
        <div class="topbar-actions">
            <a href="{{ route('registration.dashboard') }}">Dashboard saya</a>
            <form method="post" action="{{ route('account.logout') }}">@csrf<button class="text-button">Keluar</button></form>
        </div>
    </header>
    <main class="form-shell">
        <a class="back-link" href="{{ route('home') }}">← Beranda</a>
        <p class="eyebrow">FORMULIR DIGITAL · TAHUN {{ now()->year }}</p>
        <h1>Pendaftaran Peserta Didik Baru</h1>
        <p class="form-intro">Isi data sesuai dokumen resmi. Berkas yang diunggah disimpan secara privat dan hanya dapat diakses petugas berwenang.</p>
        @if ($errors->any())
            <div class="form-alert" role="alert">
                <strong>Periksa kembali formulir.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <form method="post" action="{{ route('registration.store') }}" enctype="multipart/form-data">
            @csrf
            <section class="form-section pathway-card">
                <div>
                    <p class="eyebrow">LANGKAH 01 · JALUR PENDAFTARAN</p>
                    <h2>Pilih jalur</h2>
                    <p>Pilih jalur resmi yang dibuka oleh sekolah. Kuota dan aturan seleksi ditetapkan panitia.</p>
                </div>
                <label>Jalur pendaftaran
                    <select name="pathway_id" required @disabled($pathways->isEmpty())>
                        <option value="">Pilih jalur</option>
                        @foreach ($pathways as $pathway)
                            <option value="{{ $pathway->id }}" @selected((string) old('pathway_id') === (string) $pathway->id)>{{ $pathway->name }}</option>
                        @endforeach
                    </select>
                    @if ($pathways->isEmpty())<small class="field-error">Pendaftaran belum dibuka. Jalur harus diaktifkan oleh admin sekolah.</small>@endif
                    @error('pathway_id')<small class="field-error">{{ $message }}</small>@enderror
                </label>
            </section>

            @foreach ($sections as $section)
                <section class="form-section">
                    <div class="section-heading">
                        <span class="step-number">{{ $loop->iteration + 1 }}</span>
                        <div><p class="eyebrow">DATA PENDAFTAR</p><h2>{{ $section['title'] }}</h2></div>
                    </div>
                    <div class="form-grid">
                        @foreach ($section['fields'] as $field)
                            @php
                                $fieldValue = old('form_data.'.$field['name']);
                                $inputType = $field['type'] ?? 'text';
                            @endphp
                            <label class="{{ $inputType === 'textarea' ? 'full-width' : '' }}">
                                {{ $field['label'] }} @if (!empty($field['required']))<span aria-hidden="true">*</span>@endif
                                @if ($inputType === 'select')
                                    <select name="form_data[{{ $field['name'] }}]" @required(!empty($field['required']))>
                                        <option value="">Pilih</option>
                                        @foreach ($field['options'] as $optionValue => $optionLabel)
                                            @php
                                                $value = is_int($optionValue) ? $optionLabel : $optionValue;
                                                $label = is_int($optionValue) ? $optionLabel : $optionLabel;
                                            @endphp
                                            <option value="{{ $value }}" @selected((string) $fieldValue === (string) $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($inputType === 'textarea')
                                    <textarea name="form_data[{{ $field['name'] }}]" rows="3" @required(!empty($field['required']))>{{ $fieldValue }}</textarea>
                                @else
                                    <input type="{{ $inputType }}" name="form_data[{{ $field['name'] }}]" value="{{ $fieldValue }}" @if (!empty($field['inputmode'])) inputmode="{{ $field['inputmode'] }}" @endif @required(!empty($field['required']))>
                                @endif
                                @error('form_data.'.$field['name'])<small class="field-error">{{ $message }}</small>@enderror
                            </label>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <section class="form-section">
                <div class="section-heading">
                    <span class="step-number">06</span>
                    <div><p class="eyebrow">LANGKAH 06 · UNGGAH BERKAS</p><h2>Dokumen persyaratan</h2></div>
                </div>
                <p class="section-note">Format PDF/JPG/PNG, maksimal 10 MB per dokumen. Foto peserta maksimal 5 MB.</p>
                <div class="form-grid">
                    @foreach ([
                        'photo' => ['Foto calon peserta', true],
                        'birth_certificate' => ['Akta kelahiran', true],
                        'family_card' => ['Kartu Keluarga', true],
                        'parent_id' => ['KTP orang tua / wali', true],
                        'elementary_diploma' => ['Ijazah / surat keterangan lulus SD', true],
                        'achievement_certificate' => ['Sertifikat prestasi (jika ada)', false],
                        'aid_card' => ['Kartu bantuan pendidikan (jika ada)', false],
                    ] as $key => [$label, $required])
                        <label class="file-field">
                            {{ $label }} @if ($required)<span aria-hidden="true">*</span>@endif
                            <input type="file" name="documents[{{ $key }}]" accept=".pdf,.jpg,.jpeg,.png" @required($required)>
                            @error('documents.'.$key)<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                    @endforeach
                </div>
            </section>

            <label class="declaration">
                <input type="checkbox" name="declaration" value="1" @checked(old('declaration')) required>
                <span>Saya menyatakan data yang diisi benar dan bersedia mengikuti proses verifikasi sekolah.</span>
            </label>
            @error('declaration')<small class="field-error">{{ $message }}</small>@enderror
            <div class="submit-row">
                <p>Pastikan data dan dokumen sudah benar sebelum dikirim.</p>
                <button class="primary-button" type="submit" @disabled($pathways->isEmpty())>Kirim pendaftaran</button>
            </div>
        </form>
    </main>
</body>
</html>
