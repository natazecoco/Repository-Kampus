# Keputusan Teknis dan Pertanyaan Terbuka

## DEC-001 — Baseline metode rekomendasi

**Status:** Diputuskan untuk baseline implementasi; validasi akademik masih diperlukan.

**Keputusan:** Gunakan pemeringkatan TF-IDF + cosine similarity murni. Overlap topik menjadi metadata/pengelompokan UI, bukan komponen skor cosine. Pemilik proyek mendelegasikan pilihan baseline teknis.

**Sisa tindak lanjut:** Cocokkan rumusan ini dengan proposal/naskah yang disetujui dan arahan pembimbing sebelum menetapkan klaim final Bab III/IV. Perubahan metode selanjutnya perlu ADR, implementasi, dan evaluasi yang diperbarui.

Rasional dan formula aktif dicatat di `docs/decisions/ADR-001-recommendation-baseline.md` dan `docs/THESIS_TRACEABILITY.md`.

## DEC-002 — Kebijakan registrasi mahasiswa

**Status:** Ditunda oleh pemilik; kebijakan verifikasi email belum diterapkan.

**Keputusan sementara:** Pertahankan pemeriksaan format dan keunikan NPM/email yang ada. Verifikasi kepemilikan email ditunda agar lingkup skripsi saat ini tidak berubah; dapat dipertimbangkan lagi setelah revisi ruang lingkup/penulisan disepakati.

**Bukti dan risiko:** Pendaftar tetap mengisi NPM sendiri dan akun langsung dibuat setelah validasi. Format dan keunikan NPM/email diperiksa, tetapi alamat email maupun kepemilikan NPM belum diverifikasi. Keputusan menunda ini bukan bukti bahwa identitas pendaftar telah dipastikan; tinjau kembali sebelum penggunaan dengan data nyata.

## DEC-003 — Metadata unggahan sementara di penyimpanan publik

**Status:** Selesai; pemilik menyetujui penghapusan dan delapan berkas metadata sudah dihapus.

**Bukti saat ini:** Sebelum penghapusan, delapan berkas `*.pdf.json` berada di `storage/app/public/livewire-tmp`. Struktur masing-masing hanya berisi kunci `name`, `type`, `size`, dan `hash`; nilai field tidak ditampilkan. Tidak ditemukan berkas PDF sementara dengan nama yang sama. Setelah penghapusan berkas yang disetujui, tidak ada lagi berkas `*.pdf.json` di folder tersebut.

**Perbaikan:** Unggahan sementara Livewire kini menggunakan disk privat `local` jika disk khusus tidak dikonfigurasi. Tes memastikan konfigurasi menunjuk ke `storage/app/private`. Hanya delapan berkas metadata yang sudah diinventarisasi yang dihapus; folder dan berkas lain tidak disentuh.

