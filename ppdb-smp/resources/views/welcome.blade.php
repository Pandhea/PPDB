<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Informasi SPMB online Yayasan Alfa Ali Masykur untuk jenjang SMP dan SMA.">
    <title>SPMB SMP Alfa Ali Masykur | Yayasan Alfa Ali Masykur</title>
    <link rel="stylesheet" href="{{ asset('css/spmb-home.css') }}">
</head>
<body>
    <header class="site-header" id="beranda">
        <div class="header-inner">
            <a class="brand" href="#beranda" aria-label="Yayasan Alfa Ali Masykur, beranda">
                <span class="brand-mark" aria-hidden="true">AA</span>
                <span class="brand-name">Yayasan <strong>Alfa Ali Masykur</strong></span>
            </a>
            <nav class="site-nav" aria-label="Navigasi utama">
                <a class="is-current" href="#beranda">Beranda</a>
                <a href="#tentang">Profil Yayasan</a>
                <a href="#sekolah">Sekolah</a>
                <a href="#informasi">Informasi</a>
            </nav>
            <a class="button button--small button--solid header-cta" href="{{ route('account.register') }}">Daftar SPMB</a>
        </div>
    </header>

    <main>
        <section class="hero hero--smp" aria-labelledby="hero-title">
            <div class="page-width hero-layout">
                <div class="hero-copy">
                    <p class="eyebrow"><span class="eyebrow-dot"></span> SPMB ONLINE · TAHUN AJARAN BARU</p>
                    <h1 id="hero-title">Tumbuh dalam ilmu, <span>berakar pada akhlak.</span></h1>
                    <p class="hero-description">Pendidikan yang memadukan pembelajaran sekolah dan nilai-nilai pesantren untuk membentuk generasi berilmu, berakhlak, dan cinta Al-Qur’an.</p>
                    <div class="hero-actions">
                        <a class="button button--solid" href="{{ route('account.register') }}">Mulai pendaftaran <span aria-hidden="true">↗</span></a>
                        <a class="button button--quiet" href="#tentang">Kenali yayasan</a>
                    </div>
                    <div class="hero-caption">
                        <span class="caption-line"></span>
                        <span>Satu yayasan, dua jenjang pendidikan</span>
                    </div>
                </div>
                <div class="hero-visual hero-visual--illustration" aria-label="Ilustrasi pendidikan Yayasan Alfa Ali Masykur">
                    <div class="visual-circle visual-circle--large"></div>
                    <div class="visual-circle visual-circle--small"></div>
                    <div class="visual-book" aria-hidden="true">
                        <span class="book-page book-page--left"></span>
                        <span class="book-page book-page--right"></span>
                        <span class="book-spine"></span>
                    </div>
                    <div class="visual-seal"><span>AA</span><small>ILMU · AKHLAK</small></div>
                    <div class="visual-label visual-label--top">Sekolah &amp; Pesantren</div>
                    <div class="visual-label visual-label--bottom">Belajar · Bertumbuh · Berprestasi</div>
                </div>
            </div>
        </section>

        <section class="notice-wrap page-width" aria-label="Informasi penerimaan">
            <div class="notice">
                <span class="notice-icon" aria-hidden="true">i</span>
                <p><strong>Informasi SPMB</strong><span>Informasi jalur, persyaratan, dan jadwal penerimaan akan diumumkan melalui laman ini.</span></p>
                <a href="{{ route('account.register') }}" aria-label="Mulai pendaftaran">Daftar sekarang <span aria-hidden="true">→</span></a>
            </div>
        </section>

        <section class="section page-width" id="sekolah">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">PILIH JENJANG</p>
                    <h2>Sekolah kami</h2>
                </div>
                <p class="section-intro">Temukan lingkungan belajar yang tepat untuk perjalanan pendidikan putra-putri Anda.</p>
            </div>
            <div class="school-grid">
                <article class="school-card school-card--smp" id="profil-smp">
                    <div class="school-card-top">
                        <span class="school-symbol" aria-hidden="true">SMP</span>
                        <span class="school-level">JENJANG MENENGAH PERTAMA</span>
                    </div>
                    <h3>SMP Alfa Ali Masykur</h3>
                    <p>Mendampingi peserta didik membangun fondasi ilmu, kemandirian, dan akhlak mulia dalam suasana sekolah dan pesantren.</p>
                    <a class="text-link" href="#pendaftaran">Lihat alur pendaftaran <span aria-hidden="true">↗</span></a>
                </article>
                <article class="school-card school-card--sma" id="profil-sma">
                    <div class="school-card-top">
                        <span class="school-symbol school-symbol--sma" aria-hidden="true">SMA</span>
                        <span class="school-level">JENJANG MENENGAH ATAS</span>
                    </div>
                    <h3>SMA Alfa Ali Masykur</h3>
                    <p>Mengembangkan potensi akademik dan karakter peserta didik sebagai bekal melanjutkan pendidikan serta mengabdi kepada masyarakat.</p>
                    <a class="text-link" href="#informasi">Kenali program sekolah <span aria-hidden="true">↗</span></a>
                </article>
            </div>
        </section>

        <section class="about-section" id="tentang">
            <div class="page-width about-layout">
                <div class="about-mark" aria-hidden="true">
                    <span class="about-mark-ring"></span>
                    <span class="about-mark-text">A<span>A</span></span>
                    <span class="about-mark-caption">ALFA ALI MASYKUR</span>
                </div>
                <div class="about-copy">
                    <p class="eyebrow">PROFIL YAYASAN</p>
                    <h2>Belajar dengan ilmu, tumbuh dengan nilai.</h2>
                    <p>Yayasan Alfa Ali Masykur menaungi pendidikan jenjang SMP dan SMA. Lingkungan belajar dirancang agar peserta didik berkembang secara akademik sekaligus mengenal nilai-nilai keislaman dan kehidupan pesantren.</p>
                    <a class="text-link" href="#informasi">Jelajahi informasi sekolah <span aria-hidden="true">→</span></a>
                </div>
                <div class="value-list">
                    <div><span>01</span><p><strong>Ilmu</strong><small>Belajar dengan rasa ingin tahu</small></p></div>
                    <div><span>02</span><p><strong>Akhlak</strong><small>Bertumbuh dalam adab dan tanggung jawab</small></p></div>
                    <div><span>03</span><p><strong>Pengabdian</strong><small>Mengamalkan ilmu untuk sesama</small></p></div>
                </div>
            </div>
        </section>

        <section class="section page-width" id="informasi">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">INFORMASI UNTUK ORANG TUA</p>
                    <h2>Mulai dengan langkah yang jelas</h2>
                </div>
                <p class="section-intro">Siapkan informasi calon murid dan ikuti proses penerimaan secara bertahap.</p>
            </div>
            <div class="steps-grid">
                <article class="step-card"><span>01</span><h3>Pilih jenjang</h3><p>Tentukan SMP atau SMA sesuai kebutuhan pendidikan calon murid.</p></article>
                <article class="step-card"><span>02</span><h3>Isi formulir</h3><p>Lengkapi data calon murid dan orang tua dengan benar.</p></article>
                <article class="step-card"><span>03</span><h3>Siapkan berkas</h3><p>Unggah dokumen yang diminta pada formulir pendaftaran.</p></article>
                <article class="step-card"><span>04</span><h3>Pantau informasi</h3><p>Periksa status pendaftaran dan pengumuman dari sekolah.</p></article>
            </div>
        </section>

        <section class="registration-cta" id="pendaftaran">
            <div class="page-width cta-inner">
                <div>
                    <p class="eyebrow eyebrow--light">SPMB YAYASAN ALFA ALI MASYKUR</p>
                    <h2>Siap melanjutkan perjalanan pendidikan?</h2>
                    <p>Pilih jenjang untuk melihat informasi penerimaan yang sesuai.</p>
                </div>
                <a class="button button--light" href="#sekolah">Lihat pilihan sekolah <span aria-hidden="true">↗</span></a>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="page-width footer-inner">
            <a class="brand brand--footer" href="#beranda">
                <span class="brand-mark" aria-hidden="true">AA</span>
                <span class="brand-name">Yayasan <strong>Alfa Ali Masykur</strong></span>
            </a>
            <p>Membentuk generasi berilmu, berakhlak, dan siap memberi manfaat.</p>
            <span class="footer-copyright">© {{ date('Y') }} Yayasan Alfa Ali Masykur</span>
        </div>
    </footer>
</body>
</html>
