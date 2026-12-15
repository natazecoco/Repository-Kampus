# Audit Activity Log

Log kronologis aktivitas pemeriksaan kualitas proyek.
Catatan lama tidak boleh dihapus atau ditimpa.

---


## 2026-12-01

### Persiapan dokumentasi audit

**Aktivitas:**
- Membuat dan memeriksa dokumen audit.
- Membuat backup dokumentasi audit.
- Menambahkan kerangka checkpoint pada AUDIT_REPORT.md.

**Hasil:**
- AUDIT_CHECKLIST.md tersedia.
- AUDIT_REPORT.md tersedia.
- FINDINGS_REGISTER.md tersedia.
- PENDING_DECISIONS.md tersedia.
- AI_HANDOFF.md tersedia.
- Backup dokumentasi audit tersedia.

**Status:** Persiapan dokumentasi selesai.

### Pemeriksaan pemetaan route autentikasi

**Aktivitas:**
- Menjalankan `php artisan route:list -v --path=register`.
- Menjalankan `php artisan route:list -v --path=login`.
- Memeriksa deklarasi route dalam `routes/web.php`.

**Hasil pemeriksaan:**
- Ditemukan beberapa alias URL login dan registrasi mahasiswa.
- Ditemukan lebih dari satu deklarasi GET dengan nama route `register`.
- GET `/register` menggunakan `AuthController@showRegister`.
- POST `/register` menggunakan `StudentAuthController@register`.
- Ditemukan pengecualian middleware `VerifyCsrfToken` pada deklarasi route registrasi.
- Route login Filament memiliki middleware `PreventRequestForgery` dalam hasil pemeriksaan route.

**Temuan terkait:**
- APP-008 — Duplikasi route/controller autentikasi.
- SEC-004 — Pengecualian middleware CSRF yang menggunakan kelas lama.

**Status:** Pemeriksaan statis dan pemetaan route selesai. Verifikasi perilaku runtime belum dilakukan.

**Batasan pemeriksaan:**
- Belum menguji login dan registrasi melalui browser.
- Belum menguji perilaku CSRF menggunakan session nyata.
- Belum memastikan resolusi seluruh named route melalui runtime.
- Belum melakukan perubahan kode atau route.

**Tindak lanjut audit:**
- Melanjutkan audit autentikasi berdasarkan bukti yang sudah dikumpulkan.
- Memperbarui checklist, findings register, dan audit report sesuai hasil pemeriksaan berikutnya.

### Perbaikan fondasi dan keterlacakan skripsi

**Perubahan statis:**
- Menghapus akun admin/password tetap dari `DatabaseSeeder` dan menambah command provisioning admin interaktif.
- Merapikan route login/registrasi, membatasi percobaan endpoint, menghapus pengecualian CSRF lama, dan mengarahkan login admin legacy ke Filament.
- Menjalankan ulang job rekomendasi setelah edit publikasi, mengganti hasil secara transaksional, dan menyimpan hingga 12 kandidat untuk bagian rekomendasi terpisah.
- Mengaktifkan filter metode penelitian, menginvalidasi kedua cache kamus topik, dan menghentikan pencatatan setiap token tak dikenal ke log tanpa batas.
- Mengubah watermark PDF agar nama/NPM pengguna dimasukkan lewat DOM `textContent`, bukan `innerHTML`.
- Membungkus merge/undo taksonomi dalam transaksi agar perubahan pivot, backup, dan status topik atomik.
- Menyatukan styling publik ke pipeline Vite/Tailwind dan memindahkan token warna/font ke theme CSS.
- Mengaktifkan discovery direktori Artisan commands pada bootstrap agar command provisioning dan pemindaian repository terdaftar.
- Membuat baseline pengembangan, ADR metode, matriks keterlacakan skripsi; memperbarui README, konteks proyek, roadmap, dan status catatan historis.

**Temuan terkait:** SEC-001/002/004, APP-001/002/004/006/008, DOC-001/002/003/004.

**Status:** Perubahan kode dan dokumentasi diterapkan secara statis. Belum ada temuan yang dinyatakan `Verified`.

**Belum dilakukan:**
- Tidak menjalankan PHPUnit, Pint, build frontend, atau uji browser pada checkpoint ini.
- Belum memetakan seluruh PDF dengan database dan menguji setiap jalur akses.
- Belum menguji proses provisioning admin, rate limiter, CSRF, queue/after-commit, named routes, filter metode, dan invalidasi cache pada runtime.
- Belum memvalidasi metode penelitian dengan naskah dan pembimbing, atau mengumpulkan label relevansi untuk evaluasi.

### Klarifikasi akses dokumen dan pembatasan path

**Kebijakan pemilik:** visibilitas dipilih admin per berkas; publikasi dapat memiliki berkas publik, berkas untuk pengguna login, dan berkas admin saja.

**Perubahan statis pada file yang sudah ada:**
- Route legacy kini memisahkan izin melihat dari izin mengunduh.
- Viewer dan route legacy menggunakan resolusi path yang menolak traversal dan memastikan file berada di root privat.
- Route download publikasi menolak path traversal, membatasi resolusi legacy pada root storage aplikasi, memindahkan pencatatan jumlah unduhan setelah file ditemukan, serta tidak lagi mengungkap path server pada pesan 404.

**Status:** Belum diuji runtime. File lama pada disk publik belum dipindahkan karena belum dipetakan ke record dan visibility masing-masing; akses URL langsung melalui symbolic link masih perlu ditangani pada tahap migrasi.

### Pembersihan kode rekomendasi dan handoff

- Menelusuri pemanggilan scorer aktif; bonus hybrid yang tersisa hanya fungsi privat tanpa pemanggil dan dihapus. Pemeringkatan TF-IDF/cosine serta metadata overlap topik tetap dipertahankan.
- Memperbarui handoff yang sebelumnya keliru menyebut tidak ada perubahan kode.
- Tidak ada file baru yang ditambahkan pada tahap ini. Backup, XML snapshot, dan view lama tetap disimpan karena fungsinya/riwayatnya belum cukup alasan untuk menghapusnya.
- Tes dan build belum dijalankan; temuan tetap belum terverifikasi runtime.

---

### Validasi baseline dan pemisahan izin akses berkas — 2026-12-01

**Baseline repository:** branch `main`; sebelum perubahan tahap ini terdapat 24 file terlacak yang berubah dan sejumlah file baru. Perubahan tersebut dipertahankan; tidak ada file yang dibuang atau di-reset. Tidak tersedia dokumen BAB I–III pada file repository yang ditemukan.

**Perubahan dan verifikasi:**
- `php artisan test`: awalnya 39/40 lulus. Tes `test_document_access_respects_visibility_and_download_permissions` mengharapkan 403 untuk route unduh legacy pada berkas tanpa izin unduh, tetapi mendapat 404 karena berkas uji tidak dibuat.
- Perbaikan: `FileAccessController` sekarang memperlakukan route `/dokumen/{file}` secara konsisten sebagai unduhan dan memeriksa izin unduh sebelum resolusi file. Inline viewing tetap memakai `DocumentController` dan hanya memerlukan izin lihat.
- Tes akses diperluas dengan file uji pada disk lokal palsu untuk mencakup guest/mahasiswa/admin, akses inline, dan unduh terlarang.
- `php artisan test`: 40/40 lulus, 123 assertions.
- `vendor/bin/pint --test app/Http/Controllers/FileAccessController.php tests/Feature/ExampleTest.php`: lulus setelah formatter diterapkan pada dua file tersebut.
- `npm run build`: berhasil menggunakan Vite 8.1.5; menghasilkan CSS 109.39 kB (16.67 kB gzip). Output memberi catatan waktu plugin Tailwind, bukan kegagalan build.
- Scorer rekomendasi kini memuat relasi pivot dan konteks topik sekaligus untuk semua publikasi yang dinilai, bukan menjalankan query topik per kandidat. Rumus skor cosine dan cakupan konteks overlap tidak berubah.
- Setelah optimasi scorer: `php artisan test` tetap lulus 40/40 dengan 123 assertions; `php -l app/Services/RecommendationScorer.php` lulus; Pint lulus untuk scorer, controller berkas, dan feature test yang disentuh.
- `php artisan route:list --except-vendor` berhasil memetakan 46 route.
- Pint seluruh repo tidak lulus karena banyak file lama memiliki perbedaan format/import. Perbaikan format massal sengaja tidak dilakukan karena akan memperbesar diff pada file yang sedang memiliki perubahan lokal.
- Audit registry Composer menemukan 83 advisori pada 21 paket terkunci (1 critical, 13 high, 26 medium, 5 low; sisanya tanpa severity terpetakan pada ringkasan). Termasuk Laravel 13.11.2 yang rentan terhadap TokenGuard bypass sampai versi perbaikan 13.27.0, serta paket Filament dan CommonMark.
- Audit npm awal menemukan 6 advisori (2 critical, 3 high, 1 moderate). `npm audit fix` memperbarui lock dalam major yang diizinkan; audit ulang melaporkan 0 vulnerabilities. Vite build tetap berhasil pada Vite 8.4.0 dan seluruh 40 tes PHP tetap lulus.
- Dry-run Composer masih merencanakan 83 update, termasuk Guzzle 7→8 dan Symfony 7→8. Tidak diterapkan karena lompatan major berpotensi memengaruhi kompatibilitas; perlu rencana constraint-minimum dan validasi tersendiri.
- Sesudah dry-run terarah, remediasi critical Composer dapat dibatasi ke `laravel/framework` 13.11.2→13.44.1 dan `laravel/prompts` 0.3.18→0.3.28 (dua update, tanpa install/remove paket). `php artisan filament:upgrade` diselesaikan terpisah setelah hook pasca-update berjalan lama; aset Filament, config, route, dan view cache berhasil diperbarui.
- Audit Composer ulang: advisori critical sudah tidak ada; masih ada 78 advisori (13 high, 24 medium, 3 low, 38 tanpa severity pada feed). Advisori high tersisa pada Filament, Guzzle, CommonMark, Symfony HttpFoundation, dan Tiptap. Paket tersebut belum diubah karena rencana menyeluruh mengandung upgrade major transitive.
- Sesudah update framework dan perintah upgrade Filament: `php artisan test` lulus 40/40 (123 assertions), route list berhasil, `npm audit` tetap 0 vulnerabilities, dan build berhasil pada Vite 8.4.0.
- Pemeriksaan kode lanjutan mengoreksi deskripsi Global IDF: job aktif melewatkan semua publikasi sebagai kandidat, sehingga IDF bersifat corpus-wide per job; bukan perubahan formula baru. `RecommendationScorer` tetap subset-scoped jika dipanggil langsung dengan subset. ADR dan matriks skripsi diperjelas; belum ada perubahan algoritma.
- Tes unit pembanding query count ditambahkan: jumlah query konteks topik tetap sama saat jumlah kandidat bertambah. Filtered scorer tests lulus 3/3.
- Auto-tagging kini hanya menambahkan topik kanonis yang aktif, termasuk saat mencocokkan slug; ancestor nonaktif/merged juga dikecualikan. Relasi topik manual tetap dipertahankan. Tes baru lulus.
- Verifikasi akhir setelah perubahan ini: `php artisan test` lulus 42/42 (126 assertions); Pint lulus untuk keenam file PHP yang disentuh pada rangkaian ini. `git diff --check` masih menandai whitespace yang sudah ada di `PublicationController.php` dan line-break Markdown di `docs/ROADMAP.md`; tidak diubah karena berada di diff lokal sebelumnya.

**Batas bukti:** belum ada uji browser, audit dependency tuntas, pengujian file historis, evaluasi relevansi, ataupun tes seluruh Pint. Pemeriksaan lanjutan mengonfirmasi job menghitung IDF dari target dan seluruh publikasi lain (corpus-wide per job), tetapi statistik dihitung ulang tanpa cache bersama dan populasi eligible belum dibatasi. Definisi corpus perlu dicocokkan dengan metodologi skripsi.

**Berkas diubah pada checkpoint ini:** `app/Http/Controllers/FileAccessController.php`, `app/Services/RecommendationScorer.php`, `app/Services/AutoTaggingService.php`, `tests/Feature/ExampleTest.php`, `tests/Unit/RecommendationScorerTest.php`, `tests/Unit/AutoTaggingServiceTest.php`, `composer.lock`, `package-lock.json`, `docs/THESIS_TRACEABILITY.md`, `docs/decisions/ADR-001-recommendation-baseline.md`, `docs/audit/AUDIT_LOG.md`, dan `docs/maintenance/AI_HANDOFF.md`. Tidak ada perubahan skema database.

---

### Re-review dan pembersihan aman — 2026-12-01

**Baseline dan perlindungan perubahan:**
- `git status --short --branch` mengonfirmasi branch `main` dengan perubahan lokal yang telah ada. Perubahan tersebut dipertahankan; tidak ada reset, stash, atau pembersihan massal.
- Tidak ada `.env` yang dibaca atau diubah. Tidak ada migration, seeder, atau perintah yang mengubah database aplikasi dijalankan.
- `phpunit.xml` menggunakan SQLite in-memory untuk tes.

**Perubahan:**
- Menghapus `app/Http/Controllers/AuthController.php` setelah pencarian referensi menunjukkan controller tersebut tidak lagi digunakan; route list dan tes aktif memakai controller autentikasi mahasiswa yang baru.
- Mengganti nama `tests/Feature/ExampleTest.php` menjadi `tests/Feature/RepositoryWorkflowTest.php`.
- Menambah tes batas rate login: lima percobaan gagal diperbolehkan untuk diuji dan percobaan keenam menerima HTTP 429.
- Menambahkan `.github/workflows/ci.yml` untuk lint sintaks PHP, tes Laravel, dan build frontend.
- Memperbarui README, konteks proyek, roadmap, checklist, findings register, laporan audit, dan handoff agar status tidak bertentangan dengan bukti terbaru.
- Tidak menghapus backup, snapshot, log historis, skrip one-off, database, atau berkas publikasi karena kepemilikan/retensinya belum dipastikan.

**Verifikasi yang dijalankan:**
- Baseline sebelum perubahan baru: 42 tes / 126 assertions lulus.
- `php artisan test`: 43 tes / 132 assertions lulus.
- `php -l` pada 119 file di `app`, `database`, `routes`, dan `tests`: seluruhnya lulus.
- `php artisan route:list --except-vendor`: 46 route terdaftar.
- `npm run build`: berhasil dengan Vite 8.4.0.
- Pint pada `app/Console/Commands/ProvisionAdmin.php` dan `tests/Feature/RepositoryWorkflowTest.php`: lulus.
- Pint seluruh repo: gagal pada banyak file lama; tidak ada format massal.
- `composer validate --strict`: valid. `git diff --check`: lulus setelah perapian whitespace yang terbatas.

**Belum diverifikasi:** hosted GitHub Actions, CSRF browser/session, akses URL langsung ke file historis, konfigurasi produksi, audit dependency baru, evaluasi relevansi, dan benchmark korpus besar.

### Re-review continuation — 2026-12-01

- Implemented cached Global IDF across all `publications` records; the eligible population is not narrowed yet.
- Publication text changes invalidate corpus cache and schedule recomputation for affected targets. Method-only changes no longer fan out; scan and edit flows refresh each target after topic tagging.
- Topic-dictionary changes invalidate recommendation corpus statistics as well as query-expansion/preprocessing caches.
- Fresh development seeding now includes an idempotent fallback topic dictionary when legacy configuration mappings are empty.
- Removed the download controller's direct fallback to the public storage root. Existing public URLs remain an inventory/policy issue.
- Added focused tests for Global IDF, topic dictionary bootstrap/cache invalidation, and queue invalidation/fan-out behavior.
- Reduced peak corpus-cache construction memory using two chunked passes and narrowed the candidate fields loaded by recommendation jobs.
- `php artisan test`: 47 tests / 140 assertions passed; PHP lint: 119 files passed; targeted Pint passed; `npm run build` passed; `composer validate --strict` passed.
- `npm audit`: zero vulnerabilities. Updated `league/commonmark` 2.8.2→2.10.11 and `ueberdosis/tiptap-php` 2.1.0→2.2.1 without package installs/removals or major-version changes; Composer advisories fell from 78/20 packages to 65/18. A minimal Filament update plan still entails Guzzle 7→8 and Symfony 7→8, so it was not applied.
- A constrained dry-run for Guzzle 7 and Symfony 7.4 could not resolve because Composer's security blocker excludes the Symfony candidates for associated advisories. No lockfile changes were made by either dry-run.
- No migration or seeder was run against the configured application database; tests used SQLite in-memory and include a focused seeder test. The `.env` file was not opened or edited. No production database or publication file was touched.

