# Keterlacakan Skripsi ke Implementasi

Dokumen kerja ini menghubungkan klaim/kebutuhan skripsi dengan implementasi dan bukti. Status "statis" berarti kode dibaca, bukan diuji runtime. Sesuaikan ID dan istilah dengan format kampus serta arahan pembimbing.

| ID | Klaim atau kebutuhan | Implementasi yang diperiksa | Bukti yang masih diperlukan | Status |
|---|---|---|---|---|
| KF-01 | Pengunjung dapat menelusuri dan mencari publikasi | `PublicationController::index/search`, `Publication` query scopes | Feature test katalog, pencarian, filter, hasil kosong | Statis; belum diverifikasi |
| KF-02 | Mahasiswa dapat mendaftar, login, dan mengelola bookmark | `StudentAuthController`, `BookmarkController`, routes web | Tes validasi, throttling, sesi, akses per role | Implementasi; belum diverifikasi runtime |
| KF-03 | Admin mengelola metadata, topik, dan berkas | Filament resources dan `AdminPanelProvider` | Matriks akses role dan tes operasi admin | Statis; belum diverifikasi |
| KF-04 | Akses file mengikuti visibilitas dan izin unduh | `PublicationFile`, `DocumentController`, `FileAccessController`, download controller | Inventaris file vs metadata, tes guest/student/admin pada semua jalur | Perlu audit data dan tes |
| KF-05 | Sistem mengurutkan rekomendasi content-based | `TextPreprocessor`, `RecommendationScorer`, `GenerateRecommendations` | Contoh hitung manual, dataset/label relevansi, hasil Precision@K | Formula statis; evaluasi belum dilakukan |
| KF-06 | Pengguna dapat menemukan publikasi berdasarkan metode penelitian | `PublicationController::search`, tautan metode di view | Feature test parameter `method` | Baru diperbaiki; belum diverifikasi |
| NFR-01 | Endpoint autentikasi membatasi percobaan | Middleware `throttle` pada endpoint login/registrasi | Uji limit per IP/akun dan pengamatan respons | Baru diperbaiki; belum diverifikasi |
| NFR-02 | Data autentikasi tidak memakai kredensial admin tetap | `DatabaseSeeder`, `ProvisionAdmin` | Inspeksi data environment dan validasi proses provisioning | Seeder diperbaiki; runtime belum diverifikasi |
| NFR-03 | Kode dan hasil dapat direproduksi | Lockfiles, migration, dokumentasi dan CI | Instalasi bersih dan workflow CI | Sebagian; CI belum tersedia |

## Protokol evaluasi rekomendasi yang perlu disepakati

Sebelum menghitung metrik, tetapkan populasi publikasi, unit yang dinilai (pasangan target-kandidat), kriteria relevan/tidak relevan, siapa penilainya, cara menangani perbedaan penilaian, nilai K, dan versi data. Simpan daftar pasangan dan label relevansi tanpa data pribadi yang tidak diperlukan.

Untuk Precision@K, hitung jumlah item relevan dalam K rekomendasi teratas dibagi K (atau jumlah hasil yang benar-benar dikembalikan jika protokol penelitian memilih definisi tersebut). Nyatakan definisi yang dipakai dan gunakan konsisten. Jangan menyamakan skor cosine dengan akurasi rekomendasi.

## Catatan metodologi saat ini

Kode aktif membuat teks dari judul, kata kunci, dan abstrak, menjalankan preprocessing Sastrawi, menghitung TF-IDF, lalu cosine similarity. Field digabung tanpa bobot khusus. Overlap topik yang ditampilkan sebagai metadata tidak ditambahkan ke skor akhir. Jelaskan perbedaan skor pemeringkatan dengan kelompok rekomendasi berbasis topik/metode pada UI. Rujuk ADR-001; keputusan akhir harus sesuai rumusan masalah dan pembimbing.

Formula pada implementasi scorer saat ini:

\[
TF(t,d)=\frac{f(t,d)}{\sum_{u}f(u,d)}, \qquad IDF(t)=\ln\left(\frac{N}{df(t)}\right), \qquad w(t,d)=TF(t,d)\times IDF(t)
\]

\[
cos(d_a,d_b)=\frac{\sum_t w(t,d_a)w(t,d_b)}{\sqrt{\sum_t w(t,d_a)^2}\sqrt{\sum_t w(t,d_b)^2}}
\]

`N` adalah jumlah seluruh dokumen publikasi yang menjadi korpus eligible, `f(t,d)` frekuensi token setelah preprocessing, dan `df(t)` jumlah dokumen yang memuat token. Implementasi saat ini memakai TF-IDF global: dokumentasi corpus dihitung dari seluruh tabel `publications`, lalu disimpan dalam cache berdasarkan jumlah publikasi, waktu perubahan terakhir, dan versi perubahan corpus. Vektor target/kandidat yang tidak hadir dalam cache corpus dibangun ulang dari metadata dan IDF global yang sama. Record dengan teks kosong ikut dihitung pada `N`, tetapi tidak menambah `df`. Skor cosine di-clamp pada rentang 0–1 dan dibulatkan empat angka desimal sebelum disimpan. Jika salah satu vektor bernorma nol, skor menjadi nol. Job menyimpan hingga 12 kandidat teratas dengan skor positif; UI memakai overlap taksonomi untuk sebagian kelompok pelengkap. Cakupan corpus ini adalah fakta implementasi dan tetap perlu dicocokkan dengan definisi populasi eligible dalam naskah.
