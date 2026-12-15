# Pengujian Black Box Arkiva

Seluruh skenario dapat dijalankan dari root proyek dengan:

```bash
php artisan test
```

Hanya kelompok black-box tambahan:

```bash
php artisan test tests/Feature/BlackBox
```

Hasil JUnit untuk dokumentasi/pengarsipan:

```bash
php artisan test tests/Feature/BlackBox --log-junit=storage/logs/blackbox-results.xml
```

Nama metode tes memuat kode TC agar mudah dicocokkan dengan tabel pengujian Bab 4.
Tes yang sudah ada di `tests/Feature` dan `tests/Unit` tidak dihapus.
