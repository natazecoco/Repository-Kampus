# Audit Report â€” Preliminary Snapshot v0.1

- **Project:** Repositori Ilmiah & Sistem Rekomendasi Literatur
- **Audit snapshot:** 2026-11-30
- **Source inspected:** `repository.zip` supplied in the conversation
- **Audit mode:** Read-only static inspection; no project source files were changed
- **Status:** Preliminary / ongoing â€” not a final quality certification

## 1. Executive summary

The project has a substantial Laravel application foundation: Laravel 13.11.2, Filament 5.6.5, PHP requirement `^8.3`, Blade, Tailwind CSS 4/Vite, Sastrawi, migrations, queue jobs, policies, and PHPUnit tests.

The repository is not a blank or structurally unsound project. The most important work is to resolve inconsistencies and reliability/security gaps rather than rewrite the application.

The highest-priority areas identified so far are:

1. A hard-coded default administrator account is created by `DatabaseSeeder`.
2. Custom login actions do not implement login throttling.
3. PDFs exist under `storage/app/public`; their visibility must be matched against database records before production because public-disk files can bypass controller authorization through the public storage link.
4. Recommendation records can become stale after editing a publication; precomputed recommendations also do not provide the complementary list as currently wired.
5. Topic dictionary bootstrap and cache invalidation are incomplete.
6. Some migrations have duplicate/guarded creation logic with unsafe rollback behavior.
7. The current uncommitted recommendation change diverges from the committed implementation and project documentation.
8. The frontend uses a development Tailwind CDN alongside a Vite/Tailwind 4 setup; the main layout does not load the Vite CSS entry.
9. Project documentation describes stale versions and features.

## 2. Verified project profile

| Area | Evidence from repository |
|---|---|
| Backend | Laravel 13.11.2 |
| Admin panel | Filament 5.6.5 |
| PHP constraint | `^8.3` |
| Frontend templates | Blade |
| CSS/build | Tailwind CSS 4, Vite 8, `@tailwindcss/vite` |
| NLP | Sastrawi 1.2.0 |
| Tests | PHPUnit 12.x in lock file |
| Database | Laravel migrations; `.env.example` defaults to SQLite; MySQL config is available |
| Queue | Laravel queue; database queue is configured in the example environment |
| Git | `main` tracks `origin/main`; local working tree contains changes |

## 3. Validation performed

- 153 PHP files passed `php -l` syntax checks in the isolated audit copy.
- `git diff --check` found trailing whitespace in the modified `PublicationController.php`.
- Current source contains 40 methods named `test_*` (rough static count).
- A tracked historical PHPUnit XML report records 15 tests / 43 assertions / 2 failures. A separate dated summary reports 33 tests / 101 assertions passed. These are historical artifacts and do not establish the current test result.
- PHPUnit could not be run in the audit runtime because PHP extensions including DOM, cURL, mbstring, XML, and PDO SQLite were unavailable.
- Vite build could not be verified: the bundled `node_modules` lacked the Linux Rolldown native binding. This is an audit-runtime/dependency packaging limitation, not proof that the application source fails to build on the developer's machine.
- No live application, real MySQL database, browser session, or production server was available for dynamic verification.

## 4. Priority recommendations

### P1 â€” Before any public deployment

- Replace or remove the hard-coded seeded administrator credential; use secure, one-time provisioning.
- Add rate limiting to custom student/admin login endpoints.
- Verify every PDF stored on the public disk is intentionally public. Move restricted files to private storage and ensure controller checks apply to all access paths.
- Remove the obsolete CSRF middleware exclusion and test registration requests with Laravel 13's `PreventRequestForgery` middleware.
- Confirm whether student registration requires proof of institutional identity (verified email/NPM or administrator approval).
- Ensure production uses `APP_DEBUG=false`, HTTPS, secure session cookies, and secrets supplied outside version control.

### P2 â€” Functional correctness and data consistency

- Regenerate recommendations after publication edits.
- Decide whether the recommendation algorithm is pure TF-IDF/Cosine or a hybrid model, then align code, tests, UI explanations, and documentation.
- Store enough recommendations for both the similar and complementary UI sections, and use the stored expanded `knowledge_overlap` value consistently.
- Seed or document the initial topic dictionary. Fix cache invalidation for both topic dictionary cache keys.
- Fix the ignored `method` search parameter.
- Make topic merge/undo and recommendation replacement transactional.
- Review duplicate migrations and their `down()` methods before relying on rollback.

### P3 â€” Maintainability and portfolio quality

- Consolidate authentication routes/controllers and remove duplicate route names/legacy paths after confirming compatibility.
- Standardize the Tailwind/Vite pipeline and load compiled assets through `@vite` in the main layout.
- Update README, PROJECT_CONTEXT, progress, roadmap, and admin guide so they describe the same application.
- Add CI for Composer/PHP tests, Pint, and frontend build.
- Move temporary scripts, backups, and generated outputs into a documented archive or remove them after confirmation.
- Add architecture, deployment, security, testing, and maintenance documentation.

## 5. Important caveats

- The archive included a local `.env` file, runtime logs, and a sizeable PDF corpus. No credential values or PDF contents are reproduced in this report. The `.env` file is not currently tracked by Git, but should not be included in future shared archives. Rotate any real third-party credentials if they were present and exposed; do not regenerate `APP_KEY` casually if encrypted data depends on it.
- The archive contains PDFs under both private and public storage paths. The included SQLite database was not sufficient to map all files to publication visibility records. The public/private mapping is therefore an open verification item, not a confirmed exposure.
- This report is based on the uploaded snapshot. Re-run affected checks after changes.

## Checkpoint 2026-12-01 — Pemetaan route autentikasi

- **Area:** Login dan registrasi mahasiswa/admin.
- **Pemeriksaan:** `php artisan route:list -v --path=register`, `php artisan route:list -v --path=login`, dan inspeksi `routes/web.php`.
- **Hasil:** Ditemukan beberapa alias route autentikasi, deklarasi GET bernama `register` yang berulang, serta pemisahan handler GET dan POST pada `/register`.
- **Temuan terkait:** APP-008 dan SEC-004.
- **Status:** Pemeriksaan pemetaan route selesai. Kedua temuan masih terbuka; perilaku runtime belum diverifikasi.
- **Bukti:** Output `route:list` dan hasil `Select-String` pada `routes/web.php`, dicatat dalam `AUDIT_LOG.md`.
- **Belum dilakukan:** Pengujian browser/session, verifikasi CSRF runtime, pengujian login/register, dan verifikasi resolusi named route.
- **Perubahan aplikasi:** Tidak ada.
- **Tindak lanjut:** Melengkapi bukti autentikasi dan memperbarui findings register serta checklist.

## Implementation checkpoint 2026-12-01 — static changes

Perubahan kode dan dokumentasi telah diterapkan pada area yang sebelumnya ditemukan bermasalah. `DatabaseSeeder` tidak lagi membuat akun admin tetap; command provisioning interaktif ditambahkan. Route autentikasi dirapikan, diberi rate limit, dan kembali memakai middleware CSRF web normal. Job rekomendasi dipicu setelah edit, penggantian hasil memakai transaksi, serta menyimpan hingga 12 kandidat. Filter metode, cache kamus, pencatatan token tak dikenal, watermark PDF, dan transaksi merge/undo topik juga diperbaiki.

Dokumentasi baseline, ADR rekomendasi, matriks keterlacakan skripsi, README, konteks proyek, roadmap, checklist, dan register temuan diperbarui.

**Status bukti:** perubahan diperiksa secara statis saja. Tidak ada PHPUnit, Pint, build frontend, route:list, browser/session, queue, database, akses file, pemindaian dependency, maupun evaluasi algoritma yang dijalankan pada checkpoint ini. Temuan berstatus `Fixed` belum berstatus `Verified`. Status Git tidak dapat dibaca karena pemeriksaan Git ditolak oleh peringatan `safe.directory`; tidak ada konfigurasi Git global yang diubah.

**Risiko/tindak lanjut utama:** verifikasi semua perubahan pada environment aplikasi; cocokkan metode rekomendasi dengan rumusan masalah dan pembimbing; inventarisasi PDF publik; putuskan kebijakan registrasi; tinjau migrasi historis sebelum mengandalkan rollback; lengkapi tes/CI dan evaluasi relevansi.

## Klarifikasi akses file

Pemilik sistem mengonfirmasi bahwa admin memilih visibility per berkas: publik, login mahasiswa, atau admin saja. Route inline legacy kini menggunakan izin lihat, sedangkan download tetap memeriksa izin download. Path private dibatasi ke root storage privat dan error tidak menampilkan path filesystem. File historis pada disk publik belum dimigrasikan; direct URL masih dapat melewati controller sehingga perlu pemetaan record dan pemindahan aman sebelum menyatakan kontrol akses lengkap.

## Re-review working tree — 2026-12-01

Bagian sebelumnya adalah snapshot audit awal dan catatan checkpoint historis. Source dan bukti yang lebih baru diperiksa ulang secara read-only. Worktree berada di branch `main` dan sudah berisi perubahan lokal; seluruh perubahan yang sudah ada dipertahankan.

### Perubahan yang dikonfirmasi

- Seeder utama tidak lagi membuat akun admin tetap. Provisioning admin dipisah ke command interaktif.
- Login/registrasi mahasiswa menggunakan limiter. Controller autentikasi lama yang tidak memiliki referensi di route/kode aktif telah dihapus setelah route list diperiksa.
- Akses lihat dan unduh berkas dipisahkan; file baru menggunakan disk privat. Inventaris file lama pada disk publik masih belum selesai.
- Scorer aktif adalah TF-IDF + cosine similarity tanpa bonus overlap. Overlap topik hanya metadata pendukung. Scorer memuat konteks topik secara batch.
- Edit publikasi memicu perhitungan ulang untuk target yang diedit, tetapi belum menjamin hasil seluruh target lain diperbarui.
- Workflow GitHub Actions ditambahkan untuk lint sintaks PHP, tes Laravel, dan build frontend.

### Bukti verifikasi lokal

- `php -l`: 119 file PHP di `app`, `database`, `routes`, dan `tests` tanpa kesalahan sintaks.
- `php artisan test`: 43 tes / 132 assertions lulus.
- `php artisan route:list --except-vendor`: 46 route terdaftar.
- `npm run build`: berhasil dengan Vite 8.4.0.
- `vendor/bin/pint --test app/Console/Commands/ProvisionAdmin.php tests/Feature/RepositoryWorkflowTest.php`: lulus.
- `vendor/bin/pint --test` seluruh repo: gagal karena banyak file lama belum mengikuti formatter; tidak dilakukan format massal.
- `composer validate --strict`: `composer.json` valid.
- `git diff --check`: lulus setelah perapian whitespace yang terbatas.

Bukti di atas berasal dari environment lokal pemeriksaan ini. Belum membuktikan workflow hosted GitHub, CSRF melalui browser/session, konfigurasi produksi, keamanan URL langsung ke file lama, evaluasi relevansi, atau kinerja pada korpus besar. Hasil audit dependency 2026-12-01 yang tercatat sebelumnya bukan pemindaian ulang pada checkpoint ini.

### Pembersihan dan batas perubahan

Nama test feature generik diperbaiki menjadi `RepositoryWorkflowTest.php`; test rate limit ditambahkan. Backup `.bak`, snapshot XML/JSON, file audit historis, skrip one-off, database, dan berkas publikasi tidak dihapus atau dipindahkan karena kepemilikan/retensinya belum dipastikan. Tidak ada `.env` yang dibaca atau diubah, tidak ada migration atau seeder yang dijalankan, dan tidak ada perubahan metode rekomendasi.

### Re-review implementation evidence — 2026-12-01

- Recommendation scoring now uses cached TF-IDF vectors and IDF from all rows in `publications`; it does not yet apply a narrower eligibility rule.
- Publication create, text updates, and deletion rotate the corpus cache version. Text changes queue recomputation for affected targets. Research-method-only edits do not fan out; publication edit and scan flows still refresh a target after topic tagging.
- Topic-dictionary save/delete clears search/preprocessing caches and rotates the recommendation corpus version.
- `DatabaseSeeder` now calls the dictionary transfer seeder; when legacy config mappings are empty, a small default dictionary is inserted idempotently.
- The legacy download controller no longer falls back to `storage/app/public`; existing direct URLs through `public/storage` still need a file-by-file inventory.
- Added focused tests for global corpus IDF, queue fan-out/invalidation, method-only updates, and default dictionary initialization.
- Corpus-cache construction now streams publication metadata in 200-row chunks and avoids holding raw TF and final TF-IDF matrices simultaneously; recommendation jobs select only text/id fields and do not eager-load topic relations.
- Current local verification: 47 tests / 140 assertions passed; 119 PHP files passed syntax lint; targeted Pint passed; production Vite build passed; `composer validate --strict` passed; `npm audit` reported zero vulnerabilities.
- `composer audit --locked` now reports 65 advisories across 18 locked packages after updating `league/commonmark` 2.8.2→2.10.11 and `ueberdosis/tiptap-php` 2.1.0→2.2.1 (both same-major). A Filament-only update still requires broad transitive changes including Guzzle 7→8 and Symfony 7→8, so it was not applied.
- A constrained Guzzle 7/Symfony 7.4 dry-run also did not resolve: Composer's security blocker excluded the Symfony 7.4 candidates because of associated advisories and requested dependency widening. No further dependency changes were made.
- No migration or seeder was run against the configured application database; PHPUnit used its SQLite in-memory database, including a focused seeder test. The `.env` file was not opened or edited. No production DB access or publication-file migration/deletion was performed.
