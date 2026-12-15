# Konteks Proyek

## Tujuan

Aplikasi Laravel untuk katalog dan pengelolaan publikasi ilmiah. Sistem menyediakan pencarian metadata/topik, halaman detail publikasi, viewer dan unduh berkas sesuai aturan akses, bookmark/preferensi topik, panel administrasi, auto-tagging, serta rekomendasi literatur.

## Stack terpasang

- PHP `^8.3`, Laravel `^13.8`, Filament `^5.6` (versi resolved terdapat di `composer.lock`)
- Blade, Vite 8, Tailwind CSS 4
- SQLite pada `.env.example`; konfigurasi koneksi lain tersedia di `config/database.php`
- Sastrawi, Laravel queue, PHPUnit 12

## Struktur domain

- `Publication`: metadata publikasi dan relasi kontainer, topik, berkas, rekomendasi, bookmark.
- `PublicationFile`: lokasi berkas dan atribut visibilitas/unduh.
- `Topic` / `TopicDictionary`: taksonomi hierarkis dan kamus alias.
- `User`: role `student` atau `admin`; hanya admin dapat masuk panel Filament.
- `Recommendation`: skor dan informasi overlap hasil job rekomendasi.

## Perilaku rekomendasi saat ini

`RecommendationScorer` memproses gabungan judul, kata kunci, dan abstrak dengan preprocessing Sastrawi, memakai TF-IDF berbasis seluruh tabel `publications`, lalu mengurutkan cosine similarity. Tidak ada bobot field pada skor aktif. Overlap topik menjadi nilai pendamping, bukan bonus pada skor cosine. Jalur job mengirim seluruh publikasi lain sebagai kandidat dan menyimpan hingga 12 kandidat positif.

Vektor TF-IDF korpus disimpan dalam cache bernama satu jam, dengan versi yang berubah ketika publikasi dibuat, teks publikasi diubah/dihapus, atau kamus topik disimpan/dihapus. Perubahan metadata non-teks tidak memicu fan-out rekomputasi; halaman edit dan perintah scan tetap memperbarui target saat relasi topik berubah. Pengubahan teks menjadwalkan target-target terdampak; fan-out ini masih dapat menghasilkan banyak job seiring ukuran korpus. Jika hasil pra-hitung tidak tersedia, halaman detail menghitung fallback secara sinkron. Halaman detail juga memiliki kelompok pelengkap berbasis topik/metode/jenis yang harus dibedakan dari skor TF-IDF. Seluruh publikasi saat ini dihitung dalam `N`/`df`; definisi populasi eligible dan evaluasi relevansi masih perlu dipastikan. Lihat `docs/decisions/ADR-001-recommendation-baseline.md` sebelum mengubah formula atau klaim skripsi.

## Autentikasi dan berkas

- Mahasiswa login dengan NPM; registrasi membuat role student.
- Filament mengelola autentikasi admin pada `/admin/login`; admin harus diprovisikan secara terpisah, bukan melalui seeder bersama.
- Route autentikasi mahasiswa memakai rate limiting dan CSRF middleware web standar.
- Disk `local` diarahkan ke `storage/app/private`. Disk `public` tetap ada untuk berkas yang memang diklasifikasikan publik; setiap file dan jalur akses harus diverifikasi terhadap kebijakan.
- Kebijakan self-registration, verifikasi kepemilikan NPM, serta klasifikasi semua PDF perlu keputusan/pemeriksaan pemilik sistem.

## Dokumentasi kerja

- `README.md`: setup lokal dan gambaran sistem.
- `docs/DEVELOPMENT_STANDARDS.md`: baseline siklus kerja, kualitas, keamanan, pengujian, dan keterlacakan skripsi.
- `docs/decisions`: ADR keputusan teknis.
- `docs/audit`: register temuan, checklist, dan bukti audit.
- `docs/ROADMAP.md`: rencana aktif dan bukti yang masih perlu dikumpulkan.
- `docs/archive/DEVELOPMENT_HISTORY.md`: log progres historis; jangan gunakan sebagai status aplikasi terkini.
- `.github/workflows/ci.yml`: pemeriksaan otomatis untuk sintaks PHP, tes, dan build frontend.

## Catatan verifikasi

Pada 2026-12-02, `php artisan test` lulus 65 tes / 234 assertions; login admin juga berhasil diverifikasi manual oleh pemilik proyek. Pemeriksaan PHP lint untuk 119 file dan `npm run build` tercatat lulus pada pemeriksaan sebelumnya. Pint lulus pada berkas yang disentuh; pemeriksaan Pint seluruh repo belum lulus karena banyak file lama perlu format. Workflow CI tersedia secara lokal, tetapi belum ada bukti hosted run. `npm audit` melaporkan 0 vulnerability; `composer audit --locked` terakhir yang tercatat melaporkan 65 advisori pada 18 package. Composer memblokir pembaruan Symfony 7.4 yang dibatasi karena advisori terkait dan meminta pelebaran dependency; rencana tersebut dapat melibatkan lompatan major, sehingga ditunda. Keberadaan tes atau artefak hasil lama bukan bukti evaluasi relevansi, keamanan runtime, performa, atau usability. Jangan mengklaim Precision@K atau SUS selesai sebelum prosedur dan hasilnya dicatat. Ikuti standar repo, pertahankan perubahan lokal, dan gunakan perubahan kecil yang bisa ditinjau.
