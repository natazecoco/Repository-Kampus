# Roadmap Pengembangan dan Skripsi

## Ringkasan

- **Proyek:** Repositori Ilmiah & Sistem Rekomendasi Literatur
- **Baseline teknis:** Laravel 13, Filament 5, Blade/Vite, Sastrawi, PHPUnit 12
- **Metode rekomendasi aktif:** content-based TF-IDF + cosine similarity; rincian dan status keputusan ada di `decisions/ADR-001-recommendation-baseline.md`.

Roadmap ini membedakan perbaikan fondasi, bukti skripsi, dan pekerjaan lanjutan. Status hanya diperbarui berdasarkan bukti yang tercatat.

## Tahap 1 — Fondasi aman dan dapat diulang

- [x] Hapus akun administrator berkredensial tetap dari seeder.
- [x] Tambahkan proses provisioning administrator dengan input password tersembunyi.
- [x] Terapkan rate limiting pada route autentikasi mahasiswa dan pertahankan CSRF web middleware.
- [x] Rapikan route alias login/registrasi dan hindari duplikasi nama route.
- [x] Perbaiki route filter metode penelitian dan invalidasi cache kamus topik.
- [x] Pertahankan pemetaan kamus yang sudah dikurasi saat seeder dijalankan ulang.
- [x] Jalankan ulang rekomendasi publikasi setelah edit dan simpan cukup kandidat untuk beberapa bagian UI.
- [ ] Verifikasi runtime seluruh alur autentikasi, queue, dan akses berkas.
- [ ] Tetapkan kebijakan registrasi mahasiswa dan verifikasi NPM/email.
- [ ] Inventarisasi tiap berkas PDF dan pastikan klasifikasi publik/terbatas konsisten pada semua jalur.
- [ ] Tinjau migrasi duplikat dan rollback pada salinan database yang aman.

## Tahap 2 — Kesesuaian metode dan naskah

- [x] Catat formula yang saat ini aktif dan batas klaim yang didukung kode.
- [ ] Cocokkan baseline dengan rumusan masalah, Bab III, serta arahan pembimbing.
- [ ] Dokumentasikan data, preprocessing, TF, IDF, cosine, kandidat, dan aturan ranking final.
- [ ] Siapkan dataset penilaian relevansi dengan kriteria dan pencatatan label.
- [ ] Hitung metrik yang disetujui (misalnya Precision@K) dan simpan prosedur serta hasilnya.
- [ ] Selaraskan diagram, screenshot, hasil, pembahasan, dan kesimpulan dengan sistem aktual.

## Tahap 3 — Bukti mutu

- [x] Jalankan suite PHPUnit; 65 tes / 234 assertions lulus pada pemeriksaan lokal 2026-12-02.
- [ ] Tambahkan cakupan uji auth, otorisasi, akses file, pencarian, job rekomendasi, dan cache.
- [ ] Tetapkan baseline Pint; pemeriksaan seluruh repo saat ini menemukan banyak file lama yang belum sesuai format.
- [x] Build Vite berhasil pada pemeriksaan lokal 2026-12-01.
- [x] Tambahkan CI untuk sintaks PHP, tes Laravel, dan build frontend.
- [ ] Tambahkan Pint dan pemindaian dependensi sebagai gate CI setelah baseline masing-masing diselesaikan.
- [ ] Lakukan evaluasi usability hanya bila termasuk ruang lingkup penelitian dan tersedia responden/protokol.
- [ ] Ukur kinerja dengan ukuran dataset serta skenario yang dicatat; optimasi berdasarkan hasil.

## Tahap 4 — Kesiapan operasional

- [ ] Dokumentasikan deployment, environment, worker queue, storage, backup/restore, dan rollback.
- [ ] Audit seluruh kontrol keamanan menggunakan checklist ASVS yang dipilih.
- [ ] Pastikan logging tidak menyimpan secret atau data teks yang tidak diperlukan.
- [ ] Rapikan artefak eksperimen dan generated files setelah fungsi serta kepemilikannya dipastikan.

## Batas klaim

Fitur yang terlihat di UI belum otomatis terbukti benar. Jangan menyatakan fitur, tes, build, keamanan, performa, kepuasan pengguna, atau metrik rekomendasi berhasil sebelum verifikasi dan bukti disimpan. Tabel keterlacakan terdapat di `THESIS_TRACEABILITY.md`.
