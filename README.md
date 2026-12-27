# SPMB Alfa Ali-Masykur

Sistem terdiri dari tiga aplikasi Laravel dan tiga database terpisah:

| Aplikasi | Folder | Database MySQL |
|---|---|---|
| PPDB SMP Alfa Ali-Masykur | `ppdb-smp` | `ppdb_smp` |
| PPDB SMA Alfa Ali-Masykur | `ppdb-sma` | `ppdb_sma` |
| Dashboard Yayasan | `ppdb-yayasan` | `ppdb_yayasan` |

Dashboard yayasan membaca ringkasan dari database sekolah. Akun dan data pendaftar tetap berada di database aplikasi sekolah masing-masing.

## Persiapan lokal (XAMPP)

1. Buat database MySQL `ppdb_smp`, `ppdb_sma`, dan `ppdb_yayasan` melalui phpMyAdmin.
2. Pada masing-masing folder aplikasi, salin `.env.example` menjadi `.env`; atur kredensial MySQL tanpa membagikannya. Gunakan database yang sesuai tabel di atas.
3. Di `ppdb-yayasan/.env`, isi juga `DB_SMP_*` dan `DB_SMA_*` dengan akses baca ke database sekolah. Untuk produksi, gunakan akun database khusus dengan hak akses minimum, bukan akun root.
4. Atur URL antar-aplikasi:
   - `ppdb-smp/.env`: `APP_URL` dan `PPDB_SMA_URL`.
   - `ppdb-sma/.env`: `APP_URL` dan `PPDB_SMP_API_URL`.
   - `ppdb-yayasan/.env`: `APP_URL`.
5. Dari setiap folder aplikasi, jalankan `composer install`, `php artisan key:generate`, lalu `php artisan migrate`.
6. Buat akun admin secara interaktif; perintah akan meminta kata sandi dan tidak menyimpannya di command history:

   ```text
   ppdb-smp:        php artisan ppdb:make-admin admin-smp@example.test
   ppdb-sma:        php artisan ppdb:make-admin admin-sma@example.test
   ppdb-yayasan:    php artisan foundation:make-admin admin-yayasan@example.test
   ```

7. Jalankan aplikasi pada port berbeda, misalnya `8000` untuk SMP, `8001` untuk SMA, dan `8002` untuk yayasan:

   ```text
   php artisan serve --port=8000
   php artisan serve --port=8001
   php artisan serve --port=8002
   ```

Jalankan migration hanya pada database kosong atau setelah backup dan pemeriksaan migrasi. Jangan pernah mengirim isi `.env` ke issue, chat, atau repositori.

## Alur operasional

- Pendaftar membuat akun, melengkapi formulir sekolah, memilih jalur yang aktif, dan mengunggah dokumen. Nomor peserta dibuat otomatis.
- Admin sekolah mengelola jalur/kuota di `/admin/jalur`, memverifikasi dokumen, memasukkan nilai tes dan rata-rata rapor, serta memvalidasi transfer manual.
- Email dikirim menggunakan konfigurasi Laravel Mail. WhatsApp dibuka sebagai tautan manual dari panel admin; sistem tidak memanggil WhatsApp API.
- Bukti pendaftaran dapat dicetak dari dashboard pendaftar.
- Pengumuman kelulusan hanya diterbitkan manual oleh admin setelah verifikasi dokumen. Ranking adalah draft dan tidak mengubah status diterima/ditolak.
- Jalur konversi di SMA harus dibuat dengan kode tepat `smp_conversion`. Pendaftar harus memiliki data SMP terverifikasi, menggunakan akun SMA dengan email yang sama, lalu mengonfirmasi nama dari tautan sekali pakai 24 jam. Berkas khusus SMA tetap dilengkapi melalui dashboard SMA.

## Konfigurasi ranking

Admin dapat menyimpan aturan JSON pada jalur. Bentuk bobot yang didukung:

```json
{"weights":{"test_score":70,"report_card_average":30}}
```

Komponen tersedia adalah `test_score` dan `report_card_average`; jumlah bobot harus 100. Nilai tes dan rata-rata rapor dapat dicatat admin di dashboard. Jika rata-rata rapor belum diisi langsung, sistem memakai rata-rata nilai semester yang tersedia. Kandidat tanpa seluruh nilai yang dibutuhkan atau dokumen terverifikasi tidak diberi ranking. Nilai akhir dan ranking hanya disimpan sebagai peringkat sementara; kuota maupun aturan ini tidak otomatis menentukan kelulusan. Tetapkan bobot berdasarkan kebijakan resmi sekolah sebelum digunakan.

## Data penelitian

Test suite menggunakan data sintetis. Untuk penelitian atau demonstrasi, gunakan data dummy dan laporkan hasil sebagai simulasi. Jangan memasukkan identitas atau dokumen siswa sungguhan tanpa dasar pemrosesan, izin, dan pengamanan yang sesuai. Formulir terenkripsi pada database aplikasi; dokumen disimpan pada disk privat, bukan `public`.
