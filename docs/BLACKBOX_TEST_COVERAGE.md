# Pemetaan Black Box Testing Bab 4 – Arkiva

Dokumen ini memetakan **52 kode uji** pada matriks rencana Black Box Testing ke tes otomatis yang tersedia.

> Status pada dokumen ini menunjukkan ketersediaan kode tes, bukan hasil kelulusan terbaru. Tes tambahan pada paket ini harus dijalankan kembali di lingkungan proyek sebelum hasil aktual Bab 4 dinyatakan PASS.

| Kode Uji | Pemetaan tes otomatis | Status kode tes |
|---|---|---|
| TC-01.01 | `BlackBox/CatalogDisplayBlackBoxTest::test_tc_01_01_home_page_displays_available_publications` | Baru ditambahkan |
| TC-02.01 | `RepositoryWorkflowTest::test_search_highlights_each_query_term_in_abstract_preview_safely` | Sudah ada |
| TC-02.02 | `BlackBox/PublicationCatalogBlackBoxTest::test_tc_02_02_search_with_keyword_without_results` | Sudah ada |
| TC-03.01 | `RepositoryWorkflowTest::test_home_page_can_filter_publications_by_topic` | Sudah ada |
| TC-03.02 | `RepositoryWorkflowTest::test_search_filters_by_research_method_and_offers_available_methods` | Sudah ada |
| TC-03.03 | `BlackBox/PublicationCatalogBlackBoxTest::test_tc_03_03_filter_publications_by_publication_type` | Sudah ada |
| TC-03.04 | `BlackBox/PublicationCatalogBlackBoxTest::test_tc_03_04_filter_publications_by_year_and_year_range` | Sudah ada |
| TC-04.01 | `BlackBox/PublicationCatalogBlackBoxTest::test_tc_04_01_publication_detail_page_is_accessible` | Sudah ada |
| TC-05.01 | `RepositoryWorkflowTest::test_saved_recommendations_explain_hierarchical_topic_overlap` | Sudah ada |
| TC-05.02 | `RepositoryWorkflowTest::test_publication_detail_page_shows_related_recommendations_when_none_are_precomputed` | Sudah ada |
| TC-06.01 | `RepositoryWorkflowTest::test_document_access_respects_visibility_and_download_permissions` – akses guest ke stream berkas publik | Sudah ada |
| TC-06.02 | `RepositoryWorkflowTest::test_document_access_respects_visibility_and_download_permissions` – guest ditolak untuk berkas authenticated | Sudah ada |
| TC-06.03 | `RepositoryWorkflowTest::test_document_access_respects_visibility_and_download_permissions` – guest ditolak untuk berkas admin | Sudah ada |
| TC-07.01 | `RepositoryWorkflowTest::test_a_registered_user_is_a_student_and_can_log_in_with_npm` | Sudah ada |
| TC-07.02 | `BlackBox/StudentAccountBlackBoxTest::test_tc_07_02_registration_rejects_invalid_input` | Sudah ada |
| TC-07.03 | `BlackBox/StudentAccountBlackBoxTest::test_tc_07_03_registration_rejects_duplicate_email_and_npm` | Sudah ada |
| TC-08.01 | `RepositoryWorkflowTest::test_a_registered_user_is_a_student_and_can_log_in_with_npm` | Sudah ada |
| TC-08.02 | `BlackBox/StudentAccountBlackBoxTest::test_tc_08_02_login_rejects_invalid_credentials` | Sudah ada |
| TC-09.01 | `RepositoryWorkflowTest::test_authenticated_student_can_open_their_dashboard_and_update_profile` | Sudah ada |
| TC-10.01 | `RepositoryWorkflowTest::test_authenticated_student_can_open_their_dashboard_and_update_profile` | Sudah ada |
| TC-10.02 | `BlackBox/StudentProfileBlackBoxTest::test_tc_10_02_invalid_profile_update_is_rejected_without_changing_saved_data` | Baru ditambahkan |
| TC-11.01 | `BlackBox/StudentAccountBlackBoxTest::test_tc_11_01_and_tc_11_02_student_can_add_and_remove_bookmark` | Sudah ada |
| TC-11.02 | `BlackBox/StudentAccountBlackBoxTest::test_tc_11_01_and_tc_11_02_student_can_add_and_remove_bookmark` | Sudah ada |
| TC-11.03 | `RepositoryWorkflowTest::test_authenticated_user_can_view_their_bookmarks_page` | Sudah ada |
| TC-12.01 | `BlackBox/StudentAccountBlackBoxTest::test_tc_12_01_and_tc_12_02_student_can_toggle_topic_preference` | Sudah ada |
| TC-12.02 | `BlackBox/StudentAccountBlackBoxTest::test_tc_12_01_and_tc_12_02_student_can_toggle_topic_preference` | Sudah ada |
| TC-13.01 | `RepositoryWorkflowTest::test_document_access_respects_visibility_and_download_permissions` – akses mahasiswa ke berkas publik | Sudah ada |
| TC-13.02 | `RepositoryWorkflowTest::test_document_access_respects_visibility_and_download_permissions` – akses mahasiswa ke berkas authenticated | Sudah ada |
| TC-13.03 | `RepositoryWorkflowTest::test_document_access_respects_visibility_and_download_permissions` – mahasiswa ditolak untuk berkas admin | Sudah ada |
| TC-14.01 | `BlackBox/StudentAccountBlackBoxTest::test_tc_14_01_student_can_logout` | Sudah ada |
| TC-15.01 | `BlackBox/AdminPanelBlackBoxTest::test_tc_15_01_and_tc_15_02_admin_panel_access_is_role_restricted` – admin diizinkan | Sudah ada |
| TC-15.02 | `BlackBox/AdminPanelBlackBoxTest::test_tc_15_01_and_tc_15_02_admin_panel_access_is_role_restricted` – mahasiswa ditolak | Sudah ada |
| TC-16.01 | `BlackBox/PublicationManagementBlackBoxTest::test_tc_16_01_admin_can_create_publication_with_metadata` | Baru ditambahkan |
| TC-16.02 | `BlackBox/PublicationManagementBlackBoxTest::test_tc_16_02_admin_can_update_publication_metadata_and_topics` | Baru ditambahkan |
| TC-16.03 | `BlackBox/PublicationManagementBlackBoxTest::test_tc_16_03_admin_can_upload_publication_file` | Baru ditambahkan |
| TC-17.01 | `BlackBox/PublicationManagementBlackBoxTest::test_tc_17_01_admin_can_update_file_visibility` | Baru ditambahkan |
| TC-17.02 | `BlackBox/PublicationManagementBlackBoxTest::test_tc_17_02_admin_can_update_file_download_permission` | Baru ditambahkan |
| TC-17.03 | `RepositoryWorkflowTest::test_document_access_respects_visibility_and_download_permissions` dan `test_a_download_is_only_available_when_explicitly_allowed` | Sudah ada |
| TC-18.01 | `BlackBox/AdminPanelBlackBoxTest::test_tc_18_01_to_tc_18_03_admin_can_manage_containers` – daftar container | Sudah ada |
| TC-18.02 | `BlackBox/AdminPanelBlackBoxTest::test_tc_18_01_to_tc_18_03_admin_can_manage_containers` – tambah dan ubah container | Sudah ada |
| TC-18.03 | `BlackBox/AdminPanelBlackBoxTest::test_tc_18_01_to_tc_18_03_admin_can_manage_containers` – hapus container | Sudah ada |
| TC-19.01 | `BlackBox/AdminPanelBlackBoxTest::test_tc_19_01_to_tc_19_03_admin_can_manage_topics` – daftar topik | Sudah ada |
| TC-19.02 | `BlackBox/AdminPanelBlackBoxTest::test_tc_19_01_to_tc_19_03_admin_can_manage_topics` – tambah dan ubah topik | Sudah ada |
| TC-19.03 | `BlackBox/AdminPanelBlackBoxTest::test_tc_19_01_to_tc_19_03_admin_can_manage_topics` – hapus topik | Sudah ada |
| TC-20.01 | `BlackBox/AdminPanelBlackBoxTest::test_tc_20_01_to_tc_20_03_admin_can_manage_users` – daftar pengguna | Sudah ada |
| TC-20.02 | `BlackBox/AdminPanelBlackBoxTest::test_tc_20_01_to_tc_20_03_admin_can_manage_users` – tambah dan ubah pengguna | Sudah ada |
| TC-20.03 | `BlackBox/AdminPanelBlackBoxTest::test_tc_20_01_to_tc_20_03_admin_can_manage_users` – hapus pengguna | Sudah ada |
| TC-21.01 | `GenerateRecommendationsTest::test_tc_21_01_creating_publication_dispatches_recommendation_jobs` | Sudah ada |
| TC-21.02 | `BlackBox/RecommendationRankingBlackBoxTest::test_tc_21_02_recommendations_are_ranked_by_score_descending` | Baru ditambahkan |
| TC-21.03 | `BlackBox/RecommendationRankingBlackBoxTest::test_tc_21_03_job_replaces_old_results_with_top_twelve_positive_candidates` | Baru ditambahkan |
| TC-21.04 | `GenerateRecommendationsTest::test_tc_21_04_publication_without_candidates_finishes_without_recommendations` | Sudah ada |
| TC-21.05 | `GenerateRecommendationsTest::test_it_removes_old_recommendations_when_all_candidates_have_zero_similarity` | Sudah ada |

## Menjalankan pengujian

Jalankan seluruh tes proyek (disarankan untuk pengujian akhir):

```bash
php artisan test
```

Jalankan file Black Box tambahan:

```bash
php artisan test tests/Feature/BlackBox
```

Simpan laporan JUnit:

```bash
php artisan test --log-junit=storage/logs/blackbox-results.xml
```

## Batasan pengujian otomatis

Tes terminal memeriksa respons aplikasi, validasi, hak akses, perubahan basis data, dan hasil proses rekomendasi. Tampilan visual, responsivitas perangkat, keterbacaan, serta kenyamanan penggunaan tetap perlu diverifikasi manual melalui browser.
