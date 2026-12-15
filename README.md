# Repositori Ilmiah & Sistem Rekomendasi Literatur

Aplikasi repositori publikasi akademik untuk mengelola metadata, berkas dokumen, taksonomi topik, pencarian, bookmark, dan rekomendasi. Panel pengelolaan menggunakan Filament; halaman katalog menggunakan Laravel Blade.

## Teknologi

- PHP `^8.3`, Laravel `^13.8`, Filament `^5.6`
- SQLite sebagai konfigurasi awal lokal (MySQL juga tersedia melalui konfigurasi Laravel)
- Blade, Vite 8, Tailwind CSS 4
- Sastrawi untuk preprocessing bahasa Indonesia
- Queue Laravel untuk pekerjaan rekomendasi
- PHPUnit 12 untuk pengujian

Versi aktual terkunci dicatat pada `composer.lock` dan `package-lock.json`.

## Persiapan lokal (Windows PowerShell)

Pastikan PHP dan Composer tersedia. Ekstensi PHP harus sesuai persyaratan Laravel/PHPUnit pada environment yang digunakan.

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
composer install
npm ci
New-Item -ItemType File -Force database/database.sqlite
php artisan key:generate
php artisan migrate --seed
npm run build
```

Atur `APP_URL`, database, queue, cache, mail, dan filesystem di `.env` sesuai environment. Seeder membuat taksonomi, entri kamus topik awal, serta satu publikasi contoh untuk development; **seeder tidak membuat akun admin**. `DatabaseSeeder` hanya untuk database development atau test yang memang boleh menerima data contoh.

Jalankan aplikasi:

```powershell
php artisan serve
```

Untuk memproses pekerjaan rekomendasi di terminal lain:

```powershell
php artisan queue:work
```

## Akun administrator

Jangan memakai kredensial default atau menyimpan password di seeder/repository. Buat akun administrator secara interaktif pada database environment yang dimaksud:

```powershell
php artisan app:provision-admin
```

Command meminta nama, email, NPM, dan password secara interaktif; password tidak ditampilkan di terminal dan tidak ditulis ke source code. Gunakan password unik minimal 12 karakter. Pastikan `.env` menunjuk ke database yang benar sebelum menjalankannya. Menghapus admin dari seeder tidak menghapus akun yang sudah pernah dibuat di database; periksa instalasi lama dan ubah/nonaktifkan akun admin bawaan melalui prosedur terkontrol.

## Pengujian dan pemeriksaan

```powershell
php artisan test
vendor/bin/pint --test
npm run build
```

Workflow CI di `.github/workflows/ci.yml` menjalankan lint sintaks PHP, PHPUnit, dan build frontend. Pint tetap perlu dijalankan lokal; baseline repository saat ini memiliki file lama yang belum lolos Pint seluruh repo, jadi jangan melakukan format massal tanpa meninjau diff. Simpan hasil pemeriksaan yang benar-benar dijalankan. Artefak hasil lama bukan bukti bahwa kode terkini lulus. Tes yang melibatkan database/berkas memakai konfigurasi PHPUnit SQLite in-memory. Workflow belum terbukti berjalan di GitHub sampai perubahan ini masuk ke remote dan menghasilkan run.

## Struktur penting

- `app/Http/Controllers` — alur HTTP, katalog, autentikasi, dan akses dokumen
- `app/Services` — preprocessing, tagging, dan scoring rekomendasi
- `app/Jobs` — pemrosesan rekomendasi di queue
- `app/Filament` — panel admin
- `database/migrations`, `database/seeders`, `database/factories` — skema dan data development
- `tests` — unit dan feature tests
- `docs/ROADMAP.md` — rencana pengembangan dan bukti yang masih dibutuhkan
- `docs/archive/DEVELOPMENT_HISTORY.md` — catatan progres historis, bukan status terkini
- `ADMIN_GUIDE.md` — panduan operasional administrator
- `docs/DEVELOPMENT_STANDARDS.md` — baseline kerja pengembangan
- `docs/decisions` — keputusan teknis yang perlu ditelusuri
- `docs/audit` — temuan dan status audit

## Penyimpanan dokumen dan produksi

Disk `local` menggunakan penyimpanan privat aplikasi. Jangan menjalankan `storage:link` untuk berkas yang dibatasi aksesnya. Pastikan seluruh route baca/unduh memeriksa izin dan file publik memang diklasifikasikan publik. Sebelum deployment, siapkan HTTPS, `APP_DEBUG=false`, cookie sesi aman, secret di luar Git, queue worker yang terkelola, backup dan uji restore, serta prosedur rollback.

## Metode rekomendasi dan skripsi

Deskripsi metode harus mengikuti kode dan eksperimen yang benar-benar dijalankan. Baseline kode saat ini dijelaskan dalam [ADR metode rekomendasi](docs/decisions/ADR-001-recommendation-baseline.md). Evaluasi relevansi dan usability belum boleh diklaim selesai tanpa dataset, prosedur, hasil, dan bukti yang dapat diperiksa. Pedoman kampus dan persetujuan pembimbing tetap menjadi acuan naskah.
