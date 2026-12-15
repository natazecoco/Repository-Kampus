# Standar Pengembangan Proyek

Dokumen ini menetapkan cara kerja yang proporsional untuk pengembangan repositori ilmiah. Standar menjadi acuan desain dan verifikasi; penggunaannya tidak menyatakan proyek tersertifikasi atau otomatis patuh penuh.

## Acuan

- [ISO/IEC/IEEE 12207:2026](https://www.iso.org/standard/90219.html) untuk proses siklus hidup perangkat lunak.
- [ISO/IEC/IEEE 29148:2018](https://www.iso.org/standard/72089.html) untuk rekayasa kebutuhan.
- [ISO/IEC 25010:2023](https://www.iso.org/standard/78176.html) untuk model kualitas produk.
- [NIST SSDF 1.1](https://csrc.nist.gov/pubs/sp/800/218/final) untuk praktik pengembangan perangkat lunak yang aman.
- [OWASP ASVS 5.0.0](https://asvs.owasp.org/) sebagai sumber persyaratan keamanan yang dapat diverifikasi. [OWASP Top 10:2025](https://top10.owasp.org/) dipakai untuk orientasi risiko, bukan bukti lulus keamanan.
- Konvensi Laravel dan gaya kode yang ditegakkan Laravel Pint. [PSR-12](https://www.php-fig.org/psr/psr-12/) menjadi baseline saat ini; revisi ke [PHP-FIG PER Coding Style](https://www.php-fig.org/per/coding-style/) dipertimbangkan sebagai keputusan terpisah.

## Siklus perubahan

Perubahan fitur atau perbaikan harus mempunyai kebutuhan dan kriteria penerimaan, analisis dampak, implementasi yang terbatas, verifikasi yang sesuai risiko, serta catatan dokumentasi. Untuk perubahan yang memengaruhi keamanan, data, autentikasi, file, algoritma, atau migrasi, catat bukti sebelum/sesudah dan cara memulihkan perubahan.

Sebelum mengubah kode, periksa instruksi repo dan perubahan lokal. Jangan menimpa atau menghapus pekerjaan yang belum dipahami. Gunakan migration baru untuk perubahan skema yang sudah mungkin diterapkan di lingkungan lain. Jangan menjalankan seed, migrasi destruktif, atau penghapusan data di produksi.

## Kebutuhan dan keterlacakan

Kebutuhan fungsional dan nonfungsional diberi ID stabil. Setiap kebutuhan penting ditautkan ke komponen implementasi dan satu atau lebih kasus uji/hasil evaluasi. Kebutuhan yang belum diputuskan diberi status terbuka; jangan menyamarkannya sebagai fitur selesai.

Kriteria kualitas perlu terukur bila memungkinkan. Contoh: operasi tulis hanya dapat dilakukan oleh role yang berwenang; file terbatas tidak dapat diunduh pengguna tanpa izin; pencarian menerima filter yang tampil di UI; metrik rekomendasi dihitung dari himpunan penilaian relevansi yang didokumentasikan.

## Arsitektur dan kode

- Ikuti struktur dan konvensi Laravel yang sudah digunakan.
- Route memetakan endpoint; controller mengatur alur HTTP; policy/otorisasi mengatur akses; service menampung logika domain yang perlu digunakan ulang atau diuji; job menangani pekerjaan antrean.
- Tambahkan abstraksi hanya saat mengurangi duplikasi atau memperjelas tanggung jawab.
- Validasi semua input server-side. Gunakan escaping Blade untuk output. Jangan membangun HTML dari data pengguna.
- Semua jalur unduh/stream harus menerapkan kebijakan akses yang sama dan memakai penyimpanan privat untuk file yang tidak publik.
- Perubahan database menjaga foreign key, constraint, konsistensi transaksi, dan kompatibilitas data lama.
- Gunakan formatter/linter proyek; jangan melakukan format massal tanpa alasan dan tinjauan diff.

## Bahasa antarmuka

- Gunakan bahasa Indonesia yang baku, alami, dan mudah dipahami pengguna umum pada halaman utama maupun panel administrasi.
- Pilih istilah yang konsisten, seperti **publikasi**, **berkas**, **kata kunci**, **kata sandi**, **masuk**, **repositori**, **mahasiswa**, dan **administrator**.
- Utamakan kalimat singkat dan langsung. Gunakan istilah teknis seperti DOI, PDF, atau NPM bila diperlukan; jelaskan istilah yang tidak umum saat pertama kali muncul.
- Hindari istilah internal atau campuran bahasa seperti *metadata*, *views*, *bookmark*, *slug*, dan *false positive* pada teks pengguna kecuali memang diperlukan dan diberi penjelasan.
- Gunakan huruf kapital seperlunya dan periksa teks tombol, pesan kesalahan, keadaan kosong, petunjuk formulir, serta nama kolom dan menu.

## Keamanan

Gunakan OWASP ASVS sebagai daftar kontrol untuk autentikasi, sesi, otorisasi, validasi, CSRF, XSS, upload/unduh, konfigurasi, logging, serta dependensi. Catat kontrol sebagai belum diperiksa, lulus, gagal, atau tidak berlaku dengan bukti. Temuan keamanan diprioritaskan berdasarkan dampak dan kemungkinan eksploitasi.

Rahasia hanya berada di environment/secret manager. `.env` dan data pribadi tidak boleh masuk ke Git atau artefak berbagi. Produksi harus menggunakan HTTPS, `APP_DEBUG=false`, cookie sesi aman, backup yang dapat dipulihkan, serta hak akses filesystem minimum.

## Pengujian dan evaluasi

- Unit test memverifikasi aturan domain terisolasi.
- Feature test memverifikasi request, autentikasi, otorisasi, validasi, dan response.
- Tes integrasi memverifikasi database, queue, dan penyimpanan berkas sesuai cakupan.
- Tes manual mencatat perangkat/browser, langkah, hasil, dan bukti.
- Evaluasi algoritma menggunakan dataset, label relevansi, prosedur penilaian, parameter, dan rumus metrik yang dijelaskan serta dapat diulang.
- Jangan menyatakan tes, build, keamanan, performa, atau usability lulus tanpa menjalankannya dan menyimpan hasilnya.

## Dokumentasi dan Git

README menjelaskan setup lokal dan cara menjalankan aplikasi yang benar. `PROJECT_CONTEXT.md` memuat arsitektur/fakta terkini. Keputusan arsitektur penting dicatat sebagai ADR dengan konteks, pilihan, keputusan, konsekuensi, bukti, dan status. Temuan audit memiliki ID, dampak, prioritas, bukti, status, dan langkah verifikasi.

Commit berisi satu tujuan yang dapat ditinjau dan memakai format Conventional Commits. Generated output, backup, log, dan file eksperimen tidak disimpan di source tree kecuali ada kebutuhan dan pemilik yang jelas. Perubahan dokumentasi harus tetap sesuai implementasi.

## Kesesuaian skripsi

Deskripsi pada naskah harus menjelaskan kode dan eksperimen yang benar-benar ada. Bedakan fakta implementasi, rancangan, hipotesis, dan pekerjaan mendatang. Algoritma, bobot, data uji, diagram, dan klaim metrik harus ditautkan ke bukti. Perubahan metode yang berdampak pada Bab III/IV harus dicatat dan diselaraskan dengan pembimbing serta pedoman kampus.

## Baseline proyek saat ini

- Laravel 13, Filament 5, Blade, Vite/Tailwind, Sastrawi, PHPUnit.
- Metode rekomendasi yang aktif di `RecommendationScorer` adalah TF-IDF + cosine similarity atas gabungan judul, kata kunci, dan abstrak tanpa bobot field. Overlap taksonomi dipakai sebagai metadata/penjelas terpisah. Ini deskripsi kode saat ini, bukan keputusan bahwa metode tersebut sudah disetujui untuk skripsi.
- Hasil evaluasi relevansi, usability, keamanan runtime, dan deployment belum boleh dinyatakan lulus sebelum ada pengukuran.
- Registrasi mandiri dan klasifikasi akses setiap PDF masih memerlukan keputusan/pemeriksaan pemilik sistem.
