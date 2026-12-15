# ADR-001: Baseline Metode Rekomendasi

- **Status:** Accepted as the implementation baseline; thesis framing still needs supervisor alignment.
- **Tanggal:** 2026-12-01

## Konteks

Dokumentasi sebelumnya menyebut beberapa pendekatan yang berbeda: TF-IDF/cosine, pembobotan field, hybrid scoring, dan personalisasi. Kode aktif `RecommendationScorer` membentuk teks dari judul, kata kunci, dan abstrak, lalu menghitung TF-IDF dan cosine. Nilai overlap topik dihitung sebagai informasi tambahan, bukan bagian skor akhir. Helper scoring hybrid yang tidak dipakai sudah dihapus untuk mencegah pembaca mengira bonus tersebut memengaruhi hasil.

Jalur produksi `GenerateRecommendations` mengambil seluruh record publikasi sebagai kandidat untuk setiap target. Implementasi saat ini memanfaatkan statistik TF-IDF dari seluruh korpus publikasi yang disimpan dalam cache bernama; skor tetap dihitung sebagai TF-IDF/cosine terhadap target dan kandidat. Korpus dicache sesuai versi perubahan corpus, sehingga create/update/delete memperbarui versi cache.

## Keputusan

Gunakan implementasi content-based TF-IDF + cosine sebagai baseline yang harus dijelaskan dan dievaluasi. Jangan mengklaim pembobotan judul/kata kunci, hybrid scoring, personalisasi berbasis perilaku, atau peningkatan kualitas tanpa implementasi aktif dan hasil evaluasi yang mendukungnya.

## Alasan

- Metode ini paling dekat dengan kode pemeringkatan yang aktif.
- Cakupan IDF aktif berasal dari seluruh tabel publikasi melalui job, bukan pre-filter kandidat per topik/metode.
- Baseline tunggal lebih mudah direproduksi dan dibandingkan dalam evaluasi skripsi.
- Overlap topik dan blok rekomendasi lain dapat dilaporkan terpisah sebagai fitur eksplorasi/penjelas selama definisi dan alurnya dibedakan dari skor cosine.
- Pemilik proyek mendelegasikan pemilihan baseline teknis; konfirmasi kesesuaian dengan naskah/pembimbing tetap diperlukan sebelum mempertahankan klaim metodologi final.

## Konsekuensi

- README, konteks proyek, diagram, Bab III, dan Bab IV harus menjelaskan formula aktual.
- Untuk klaim kualitas, siapkan dokumen relevansi publikasi dan hitung metrik yang dipilih, misalnya Precision@K. Jangan menyebut hasil sebelum eksperimen dilakukan.
- Jika skripsi yang sudah disetujui mengharuskan hybrid/field-weighted scoring, revisi ADR ini dan implementasi secara terukur sebelum menyelaraskan naskah.
- Statistik corpus kini dicache per versi. Perubahan teks publikasi dan kamus topik memutar versi cache; validasi pada driver cache terdistribusi dan pemulihan cache setelah kegagalan deployment masih perlu diuji. Populasi saat ini adalah seluruh record `publications`; jangan menyebutnya corpus eligible tanpa definisi dan implementasi kriteria kelayakan yang eksplisit.

## Bukti yang diperlukan

- Snapshot dataset dan kriteria relevansi.
- Prosedur anotasi/penilaian relevansi.
- Parameter dan rumus metrik.
- Hasil eksperimen yang dapat diulang.
- Persetujuan kesesuaian metode dengan pembimbing dan pedoman kampus.
