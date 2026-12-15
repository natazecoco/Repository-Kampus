<?php

namespace Tests\Feature;

use App\Jobs\GenerateRecommendations;
use App\Models\Container;
use App\Models\Publication;
use App\Models\PublicationFile;
use App\Models\Recommendation;
use App\Models\Topic;
use App\Models\User;
use App\Services\RecommendationScorer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RepositoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('<title>Beranda | Arkiva</title>', false)
            ->assertSee('aria-label="Beranda Arkiva"', false)
            ->assertSee('id="mobile-bottom-navigation"', false)
            ->assertSee('data-mobile-login-action', false)
            ->assertSee('aria-label="Cari publikasi"', false)
            ->assertDontSee('href="#"', false)
            ->assertDontSee('RepoIlmiah.', false)
            ->assertSee('alt="Logo Universitas Gunadarma"', false)
            ->assertSee('rel="icon" type="image/png" href="'.asset('images/gunadarma-logo.png').'"', false);
    }

    public function test_student_auth_pages_share_the_arkiva_intro_panel(): void
    {
        foreach ([
            route('student.login') => 'Masuk ke Arkiva',
            route('student.register') => 'Buat akun Arkiva',
        ] as $url => $heading) {
            $this->get($url)
                ->assertOk()
                ->assertSee($heading)
                ->assertSee('aria-label="Tentang Arkiva"', false)
                ->assertSee('alt="Logo Universitas Gunadarma"', false);
        }
    }

    public function test_home_page_can_filter_publications_by_topic(): void
    {
        $topic = Topic::create([
            'name' => 'Kecerdasan Buatan',
            'slug' => 'kecerdasan-buatan',
        ]);

        $otherTopic = Topic::create([
            'name' => 'Sistem Informasi',
            'slug' => 'sistem-informasi',
        ]);

        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);

        $matchingPublication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Publikasi AI',
            'author' => 'Penulis AI',
            'year' => 2026,
            'abstract' => 'Abstrak untuk pengujian filter topik.',
            'keywords' => 'topik, ai',
        ]);
        $matchingPublication->topics()->attach($topic->id);

        $otherPublication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Publikasi SI',
            'author' => 'Penulis SI',
            'year' => 2026,
            'abstract' => 'Abstrak untuk pengujian filter topik lainnya.',
            'keywords' => 'topik, si',
        ]);
        $otherPublication->topics()->attach($otherTopic->id);

        // Filter topik diuji pada rute search dan topic.show
        $response = $this->get(route('search', ['topic' => $topic->slug]));

        $response->assertOk();
        $response->assertSee($matchingPublication->title);
        $response->assertDontSee($otherPublication->title);

        $response2 = $this->get(route('topic.show', $topic->slug));
        $response2->assertOk();
        $response2->assertSee($matchingPublication->title);
        $response2->assertDontSee($otherPublication->title);
    }

    public function test_home_page_shows_popular_publications_by_real_view_count(): void
    {
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);

        $popularPublication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Publikasi Banyak Dibaca',
            'author' => 'Penulis Populer',
            'year' => 2026,
            'abstract' => 'Publikasi dengan jumlah pembacaan tinggi.',
            'keywords' => 'popularitas, repository',
            'views_count' => 80,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Publikasi Populer')
            ->assertSee($popularPublication->title)
            ->assertSee('80 kali dilihat');
    }

    public function test_search_filters_by_research_method_and_offers_available_methods(): void
    {
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);

        $matchingPublication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Penelitian Kuantitatif',
            'author' => 'Penulis Kuantitatif',
            'year' => 2026,
            'abstract' => 'Abstrak metode kuantitatif.',
            'keywords' => 'metode, kuantitatif',
            'research_method' => 'Kuantitatif',
        ]);

        $otherPublication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Penelitian Kualitatif',
            'author' => 'Penulis Kualitatif',
            'year' => 2026,
            'abstract' => 'Abstrak metode kualitatif.',
            'keywords' => 'metode, kualitatif',
            'research_method' => 'Kualitatif',
        ]);

        $matchingPublication->topics()->attach([
            Topic::create(['name' => 'Topik Satu', 'slug' => 'topik-satu'])->id,
            Topic::create(['name' => 'Topik Dua', 'slug' => 'topik-dua'])->id,
            Topic::create(['name' => 'Topik Tiga', 'slug' => 'topik-tiga'])->id,
        ]);

        $response = $this->get(route('search', ['method' => 'Kuantitatif']));

        $response->assertOk()
            ->assertSee('<title>Pencarian Publikasi | Arkiva</title>', false)
            ->assertSee($matchingPublication->title)
            ->assertDontSee($otherPublication->title)
            ->assertSee('Metode penelitian')
            ->assertSee('name="method" value="Kuantitatif"', false)
            ->assertSee('role="listbox"', false)
            ->assertSee('role="option"', false)
            ->assertSee('aria-selected="true"', false)
            ->assertSee('Kualitatif')
            ->assertSee('#Topik Satu')
            ->assertSee('#Topik Dua')
            ->assertDontSee('#Topik Tiga')
            ->assertSee('+1 topik')
            ->assertSee('Detail')
            ->assertSee('aria-controls="mobile-search-filters"', false)
            ->assertSee('lg:hidden', false)
            ->assertSee('x-teleport="body"', false)
            ->assertSee('z-[60]', false)
            ->assertSee('aria-label="Tutup filter pencarian"', false)
            ->assertSee('@keydown.escape.window="filterOpen = false"', false);
    }

    public function test_search_can_sort_by_popularity_and_preserves_filters(): void
    {
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);
        $topic = Topic::create([
            'name' => 'Sistem Informasi',
            'slug' => 'sistem-informasi',
        ]);
        $lessViewed = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Publikasi Sedikit Dilihat',
            'author' => 'Penulis Pertama',
            'year' => 2025,
            'abstract' => 'Karya tentang sistem informasi.',
            'keywords' => 'sistem informasi',
            'views_count' => 4,
        ]);
        $moreViewed = Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Publikasi Banyak Dilihat',
            'author' => 'Penulis Kedua',
            'year' => 2026,
            'abstract' => 'Karya lain tentang sistem informasi.',
            'keywords' => 'sistem informasi',
            'views_count' => 90,
        ]);
        $lessViewed->topics()->attach($topic->id);
        $moreViewed->topics()->attach($topic->id);

        $this->get(route('search', [
            'topic' => $topic->slug,
            'sort' => 'popular',
        ]))
            ->assertOk()
            ->assertSeeInOrder([
                $moreViewed->title,
                $lessViewed->title,
            ])
            ->assertSee('name="sort" value="popular"', false)
            ->assertSee('role="listbox" aria-label="Urutkan publikasi"', false);
    }

    public function test_search_highlights_each_query_term_in_abstract_preview_safely(): void
    {
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);

        $publication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Sistem Penelitian',
            'author' => 'Penulis Test',
            'year' => 2026,
            'abstract' => 'Recommendation systems & information retrieval.',
            'keywords' => 'recommendation, systems',
        ]);

        $response = $this->get(route('search', ['search' => 'recommendation systems']));

        $response->assertOk()
            ->assertSee($publication->title)
            ->assertSee('<mark class="rounded-sm bg-yellow-100/80 px-1 font-medium text-yellow-900">Recommendation</mark>', false)
            ->assertSee('<mark class="rounded-sm bg-yellow-100/80 px-1 font-medium text-yellow-900">systems</mark>', false)
            ->assertSee('&amp; information retrieval.', false);
    }

    public function test_a_registered_user_is_a_student_and_can_log_in_with_npm(): void
    {
        $response = $this->post('/register', [
            'name' => 'Mahasiswa Test',
            'email' => 'mahasiswa@example.com',
            'npm' => '12345678',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'npm' => '12345678',
            'role' => 'student',
        ]);

        $this->post('/login', [
            'npm' => '12345678',
            'password' => 'password123',
        ])->assertRedirect('/');
    }

    public function test_student_login_is_rate_limited(): void
    {
        $credentials = [
            'npm' => '12345678',
            'password' => 'incorrect-password',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', $credentials)->assertSessionHasErrors();
        }

        $this->post('/login', $credentials)->assertStatus(429);
    }

    public function test_only_administrators_can_access_the_filament_panel(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->assertFalse($student->canAccessPanel(app('filament')->getPanel('admin')));
        $this->assertTrue($admin->canAccessPanel(app('filament')->getPanel('admin')));
    }

    public function test_admin_login_loads_livewire_without_corrupting_its_javascript_response(): void
    {
        $loginPage = $this->get('/admin/login');

        $loginPage->assertOk()
            ->assertSee('wire:submit="authenticate"', false)
            ->assertSee('x-bind:type="isPasswordRevealed ? \'text\' : \'password\'"', false)
            ->assertSee('/livewire-assets/livewire-v2.js', false);

        $livewireScript = $this->get('/livewire-assets/livewire-v2.js');

        $livewireScript->assertOk();

        ob_start();
        $livewireScript->baseResponse->sendContent();
        $scriptContent = ob_get_clean();

        $this->assertStringStartsWith('(() =>', $scriptContent);
        $this->assertStringEndsWith("*/\n", $scriptContent);
    }

    public function test_technical_whitelist_configuration_does_not_emit_output(): void
    {
        ob_start();
        require config_path('technical_whitelist.php');
        $output = ob_get_clean();

        $this->assertSame('', $output);
    }

    public function test_authenticated_user_can_view_their_bookmarks_page(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);
        $publication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Dokumen Tersimpan',
            'author' => 'Penulis Tersimpan',
            'year' => 2026,
            'abstract' => 'Abstrak untuk bookmark.',
            'keywords' => 'bookmark, test',
        ]);
        $publication->topics()->attach(Topic::create([
            'name' => 'Rekomendasi',
            'slug' => 'rekomendasi',
        ])->id);

        $user->bookmarks()->create(['publication_id' => $publication->id]);
        $preferredTopic = Topic::create([
            'name' => 'Sistem Informasi',
            'slug' => 'sistem-informasi',
        ]);
        $user->topicPreferences()->create([
            'topic_id' => $preferredTopic->id,
            'preference_type' => 'interest',
        ]);

        $response = $this->actingAs($user)->get(route('bookmarks.index'));

        $response->assertOk();
        $response->assertSee('Bacaan tersimpan');
        $response->assertSee($publication->title);
        $response->assertSee($preferredTopic->name)
            ->assertSee(route('search', ['topic' => $preferredTopic->slug]))
            ->assertSee('aria-label="Hapus topik favorit Sistem Informasi"', false);
    }

    public function test_bookmark_list_is_paginated_and_displays_the_total_count(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);

        for ($number = 1; $number <= 13; $number++) {
            $publication = Publication::create([
                'container_id' => $container->id,
                'type' => 'thesis',
                'title' => "Publikasi tersimpan {$number}",
                'author' => 'Penulis',
                'year' => 2026,
                'abstract' => 'Abstrak bacaan tersimpan.',
                'keywords' => 'bacaan, tersimpan',
            ]);
            $bookmark = $user->bookmarks()->create(['publication_id' => $publication->id]);
            $bookmark->forceFill(['created_at' => now()->subDays($number)])->save();
        }

        $firstPage = $this->actingAs($user)->get(route('bookmarks.index'));

        $firstPage->assertOk()
            ->assertSee('13 publikasi tersimpan')
            ->assertSee('Publikasi Tersimpan 1')
            ->assertDontSee('Publikasi Tersimpan 13')
            ->assertSee('page=2');

        $this->get(route('bookmarks.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('13 publikasi tersimpan')
            ->assertSee('Publikasi Tersimpan 13');
    }

    public function test_empty_bookmark_page_offers_discovery_actions_for_reading_and_topics(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $this->actingAs($user)
            ->get(route('bookmarks.index'))
            ->assertOk()
            ->assertSee('Belum ada bacaan tersimpan')
            ->assertSee('Jelajahi publikasi')
            ->assertSee('Belum ada topik favorit yang dipilih.')
            ->assertSee('Cari publikasi untuk memilih topik')
            ->assertSee(route('search'));
    }

    
    public function test_dashboard_shows_only_recent_bookmarks_but_keeps_the_total_count(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);

        for ($number = 1; $number <= 4; $number++) {
            $publication = Publication::create([
                'container_id' => $container->id,
                'type' => 'thesis',
                'title' => "Dashboard Tersimpan {$number}",
                'author' => 'Penulis',
                'year' => 2026,
                'abstract' => 'Abstrak bacaan dashboard.',
                'keywords' => 'dashboard',
            ]);

            $bookmark = $user->bookmarks()->create([
                'publication_id' => $publication->id,
            ]);

            $bookmark->forceFill([
                'created_at' => now()->subDays($number),
            ])->save();
        }

        $response = $this->actingAs($user)
            ->get(route('student.dashboard'));

        $response->assertOk()
            ->assertSee('Dashboard Tersimpan 1')
            ->assertSee('Dashboard Tersimpan 2')
            ->assertSee('Dashboard Tersimpan 3')
            ->assertSee('<p class="mt-3 text-3xl font-black text-gundar-dark">4</p>', false)
            ->assertSee('Jumlah dokumen yang sudah disimpan.');

        // Pastikan daftar bookmark terbaru hanya berisi tiga publikasi.
        // $crawler = new \Symfony\Component\DomCrawler\Crawler(
        //     $response->getContent()
        // );
        // Pastikan dashboard hanya menampilkan tiga bookmark terbaru.
        $response->assertSee('Dashboard Tersimpan 1')
            ->assertSee('Dashboard Tersimpan 2')
            ->assertSee('Dashboard Tersimpan 3')
            ->assertDontSee('Dashboard Tersimpan 4');

        $recentBookmarks = $crawler->filter('h2')->reduce(
            fn ($node) => trim($node->text()) === 'Terakhir disimpan'
        );

        $this->assertCount(1, $recentBookmarks);

        $recentList = $recentBookmarks
            ->closest('div')
            ->filterXPath('following-sibling::ul[1]');

        $this->assertCount(3, $recentList->filter('li'));
        $this->assertStringNotContainsString(
            'Dashboard Tersimpan 4',
            $recentList->text()
        );
    }


    public function test_home_page_shows_bookmark_action_for_authenticated_users(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);
        Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Dokumen dengan Tombol Bookmark',
            'author' => 'Penulis Bookmark',
            'year' => 2026,
            'abstract' => 'Abstrak untuk tombol bookmark.',
            'keywords' => 'bookmark, home',
        ]);

        $response = $this->actingAs($user)->get(route('home'));

        $response->assertOk();
        $response->assertSee('☆ Simpan');
    }

    public function test_home_page_shows_personalized_recommendations_for_authenticated_users(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);

        $topic = Topic::create([
            'name' => 'Machine Learning',
            'slug' => 'machine-learning',
        ]);

        $bookmarkedPublication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Skripsi tentang AI',
            'author' => 'Penulis AI',
            'year' => 2026,
            'abstract' => 'Abstrak terkait AI.',
            'keywords' => 'ai, machine learning',
        ]);
        $bookmarkedPublication->topics()->attach($topic->id);

        $recommendedPublication = Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Artikel yang direkomendasikan',
            'author' => 'Penulis Rekomendasi',
            'year' => 2026,
            'abstract' => 'Abstrak yang relevan dengan machine learning.',
            'keywords' => 'recommendation, machine learning',
        ]);
        $recommendedPublication->topics()->attach($topic->id);

        $user->bookmarks()->create(['publication_id' => $bookmarkedPublication->id]);
        $user->topicPreferences()->create(['topic_id' => $topic->id, 'preference_type' => 'interest']);

        $response = $this->actingAs($user)->get(route('home'));

        $response->assertOk();
        $response->assertSee('Rekomendasi untuk Anda');
        $response->assertSee($recommendedPublication->title);
        $response->assertSee('Berdasarkan topik favorit Anda');
        $response->assertSee('Metode penelitian belum dicatat');
    }

    public function test_home_page_guides_students_when_topic_preferences_have_no_new_publications(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);
        $topic = Topic::create([
            'name' => 'Machine Learning',
            'slug' => 'machine-learning',
        ]);
        $publication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Publikasi yang Sudah Disimpan',
            'author' => 'Penulis',
            'year' => 2026,
            'abstract' => 'Publikasi untuk menguji rekomendasi kosong.',
            'keywords' => 'machine learning',
        ]);

        $publication->topics()->attach($topic->id);
        $user->bookmarks()->create(['publication_id' => $publication->id]);
        $user->topicPreferences()->create(['topic_id' => $topic->id, 'preference_type' => 'interest']);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Belum ada rekomendasi baru untuk topik favorit Anda.')
            ->assertSee('Jelajahi publikasi')
            ->assertSee('Kelola topik favorit');
    }

    public function test_topic_hierarchy_alone_does_not_create_main_recommendations(): void
    {
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);

        $parentTopic = Topic::create([
            'name' => 'Web Development',
            'slug' => 'web-development',
            'is_active' => true,
        ]);

        $childTopic = Topic::create([
            'name' => 'MVC',
            'slug' => 'mvc',
            'parent_id' => $parentTopic->id,
            'is_active' => true,
        ]);

        $targetPublication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Laravel dari Nol',
            'author' => 'Penulis Laravel',
            'year' => 2026,
            'abstract' => 'Panduan dasar untuk mengembangkan aplikasi web.',
            'keywords' => 'laravel, framework, backend',
        ]);
        $targetPublication->topics()->attach($parentTopic->id);

        $relatedPublication = Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Teknik Arsitektur Aplikasi Modern',
            'author' => 'Penulis Lain',
            'year' => 2026,
            'abstract' => 'Studi tentang pola desain aplikasi yang terstruktur.',
            'keywords' => 'architecture, patterns, modularity',
        ]);
        $relatedPublication->topics()->attach($childTopic->id);

        $job = new GenerateRecommendations($targetPublication);
        $job->handle();

        $this->assertFalse(
            Recommendation::where('publication_id', $targetPublication->id)
                ->where('recommended_id', $relatedPublication->id)
                ->exists(),
            'Kesamaan hierarki topik saja tidak boleh menghasilkan rekomendasi utama.'
        );
    }

    public function test_search_can_expand_queries_using_topic_hierarchy(): void
    {
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);

        $parentTopic = Topic::create([
            'name' => 'Web Development',
            'slug' => 'web-development',
            'is_active' => true,
        ]);
        Topic::create([
            'name' => 'MVC',
            'slug' => 'mvc',
            'parent_id' => $parentTopic->id,
            'is_active' => true,
        ]);

        $publication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Pemodelan Arsitektur MVC',
            'author' => 'Penulis MVC',
            'year' => 2026,
            'abstract' => 'Dokumen tentang implementasi arsitektur aplikasi.',
            'keywords' => 'mvc, architecture',
        ]);
        $publication->topics()->attach($parentTopic->id);

        $response = $this->get(route('search', ['search' => 'development']));

        $response->assertOk();
        $response->assertSee($publication->title);
    }

    public function test_authenticated_student_can_open_their_dashboard_and_update_profile(): void
    {
        $user = User::factory()->create([
            'role' => 'student',
            'name' => 'Mahasiswa Lama',
            'email' => 'lama@example.com',
        ]);

        $response = $this->actingAs($user)->get(route('student.dashboard'));

        $response->assertOk();
        $response->assertSee('Profil Saya');
        $response->assertSee('Ubah kata sandi');
        $response->assertSee('Jelajahi publikasi')
            ->assertSee('Cari publikasi');
        $response->assertSee('<title>Profil Mahasiswa | Arkiva</title>', false)
            ->assertSee('id="mobile-bottom-navigation"', false)
            ->assertDontSee('data-mobile-login-action', false)
            ->assertSee('Profil Saya')
            ->assertSee('Keluar')
            ->assertSee('action="'.route('student.logout').'"', false);

        $validationResponse = $this->actingAs($user)
            ->from(route('student.dashboard'))
            ->followingRedirects()
            ->post(route('student.profile.update'), [
                'name' => 'Mahasiswa Lama',
                'email' => 'lama@example.com',
                'password' => 'short',
                'password_confirmation' => 'short',
            ]);

        $validationResponse->assertOk();
        $this->assertMatchesRegularExpression(
            '/<details[^>]*\bopen\b[^>]*>/',
            $validationResponse->getContent()
        );

        $updateResponse = $this->actingAs($user)->post(route('student.profile.update'), [
            'name' => 'Mahasiswa Baru',
            'email' => 'baru@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $updateResponse->assertRedirect(route('student.dashboard'));
        $this->assertSame('Mahasiswa Baru', $user->fresh()->name);
        $this->assertSame('baru@example.com', $user->fresh()->email);
    }

    public function test_home_page_can_show_topic_hierarchy_and_semantic_related_results(): void
    {
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);

        $parentTopic = Topic::create([
            'name' => 'Artificial Intelligence',
            'slug' => 'artificial-intelligence',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $childTopic = Topic::create([
            'name' => 'Machine Learning',
            'slug' => 'machine-learning',
            'parent_id' => $parentTopic->id,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $publication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Deep Learning for Recommendation',
            'author' => 'Penulis Test',
            'year' => 2026,
            'abstract' => 'A study on recommendation systems using deep learning.',
            'keywords' => 'recommendation, deep learning',
        ]);
        $publication->topics()->attach($childTopic->id);

        $response = $this->get(route('search', ['search' => 'recommendation systems']));

        $response->assertOk();
        $response->assertSee('Machine Learning');
        $response->assertSee($publication->title);
    }

    public function test_document_access_respects_visibility_and_download_permissions(): void
    {
        Storage::fake('local');
        $publication = $this->makePublication();
        $publicFile = PublicationFile::create([
            'publication_id' => $publication->id,
            'section' => 'cover',
            'title' => 'Cover',
            'file_path' => 'publications_pdf/cover.pdf',
            'access_type' => 'public',
            'visibility' => 'public',
            'allow_download' => false,
        ]);
        $internalFile = PublicationFile::create([
            'publication_id' => $publication->id,
            'section' => 'chapter_1',
            'title' => 'Bab I',
            'file_path' => 'publications_pdf/chapter-1.pdf',
            'access_type' => 'restricted',
            'visibility' => 'authenticated',
            'allow_download' => false,
        ]);
        $adminFile = PublicationFile::create([
            'publication_id' => $publication->id,
            'section' => 'approval_sheet',
            'title' => 'Lembar Pengesahan',
            'file_path' => 'publications_pdf/approval.pdf',
            'access_type' => 'restricted',
            'visibility' => 'admin',
            'allow_download' => false,
        ]);

        foreach ([$publicFile, $internalFile, $adminFile] as $file) {
            Storage::disk('local')->put($file->file_path, '%PDF-1.4 test');
        }

        $this->get(route('publications.viewer', $publication))
            ->assertOk()
            ->assertSee('Cover')
            ->assertDontSee('Bab I')
            ->assertSee('aria-label="Buka daftar berkas"', false)
            ->assertSee('aria-label="Perkecil tampilan PDF"', false)
            ->assertSee('aria-label="Perbesar tampilan PDF"', false)
            ->assertSee('id="page-count-label" aria-live="polite"', false)
            ->assertSee('id="mobile-outline-layer"', false);
        $this->get(route('file.akses', $publicFile))->assertForbidden();
        $this->get(route('document.stream', $publicFile))->assertOk();
        $this->get(route('publications.viewer', ['publication' => $publication, 'file' => $internalFile]))->assertOk();
        $this->get(route('document.stream', $internalFile))->assertForbidden();

        $student = User::factory()->create(['role' => 'student']);
        $this->actingAs($student)
            ->get(route('publications.viewer', ['publication' => $publication, 'file' => $internalFile]))
            ->assertOk()
            ->assertSee('Bab I')
            ->assertDontSee('Lembar Pengesahan');
        $this->get(route('document.stream', $internalFile))->assertOk();
        $this->get(route('file.akses', $internalFile))->assertForbidden();
        $this->get(route('document.stream', $adminFile))->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('publications.viewer', ['publication' => $publication, 'file' => $adminFile]))
            ->assertOk()
            ->assertSee('Lembar Pengesahan');
    }

    public function test_publication_detail_page_shows_related_recommendations_when_none_are_precomputed(): void
    {
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);

        $targetPublication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Deep Learning for Recommendation Systems',
            'author' => 'Penulis Target',
            'year' => 2026,
            'abstract' => 'A study on recommendation systems using deep learning.',
            'keywords' => 'recommendation, deep learning',
            'research_method' => 'Kualitatif',
        ]);

        $relatedPublication = Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Related Recommendation Article',
            'author' => 'Penulis Terkait',
            'year' => 2026,
            'abstract' => 'An article about recommendation systems and deep learning.',
            'keywords' => 'recommendation, deep learning',
            'research_method' => 'Kualitatif',
        ]);

        $parentTopic = Topic::create([
            'name' => 'Ilmu Komputer',
            'slug' => 'ilmu-komputer',
        ]);
        $childTopic = Topic::create([
            'name' => 'Sistem Rekomendasi',
            'slug' => 'sistem-rekomendasi',
            'parent_id' => $parentTopic->id,
        ]);
        $targetPublication->topics()->attach($parentTopic->id);
        $relatedPublication->topics()->attach($childTopic->id);

        Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Biologi Molekuler',
            'author' => 'Penulis Lain',
            'year' => 2025,
            'abstract' => 'Penelitian genetika dan organisme.',
            'keywords' => 'biologi, genetika, organisme',
        ]);

        Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Astronomy of Distant Galaxies',
            'author' => 'Penulis Tidak Terkait',
            'year' => 2026,
            'abstract' => 'Observational analysis of exoplanets, nebulae, constellations, and telescope imaging.',
            'keywords' => 'astronomy, exoplanets, nebulae, constellations',
        ]);

        $response = $this->get(route('publications.show', $targetPublication));

        $response->assertOk();
        $response->assertSee('Publikasi serupa');
        $response->assertSee($relatedPublication->title);
        $response->assertSee('Info terkait:');
        $response->assertSee('Disusun berdasarkan kemiripan judul, kata kunci, dan abstrak.');
        $response->assertSee('Rumpun topik terkait');
        $response->assertSee('Metode sama');
        $response->assertSee('<title>'.$targetPublication->title.' | Arkiva</title>', false);
        $response->assertSee('id="publication-files"', false);
        $response->assertSee('id="related-publications"', false);
        $response->assertSee('Belum ada berkas');
        $response->assertDontSee('0 berkas · Lihat berkas');
    }

    public function test_saved_recommendations_explain_hierarchical_topic_overlap(): void
    {
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);
        $parentTopic = Topic::create([
            'name' => 'Ilmu Komputer',
            'slug' => 'ilmu-komputer',
        ]);
        $childTopic = Topic::create([
            'name' => 'Sistem Rekomendasi',
            'slug' => 'sistem-rekomendasi',
            'parent_id' => $parentTopic->id,
        ]);

        $target = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Target Publikasi',
            'author' => 'Penulis Target',
            'year' => 2026,
            'abstract' => 'Abstrak target.',
            'keywords' => 'target',
        ]);
        $candidate = Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Publikasi Anak Topik',
            'author' => 'Penulis Kandidat',
            'year' => 2026,
            'abstract' => 'Abstrak kandidat.',
            'keywords' => 'kandidat',
        ]);

        $target->topics()->attach($parentTopic->id);
        $candidate->topics()->attach($childTopic->id);
        Recommendation::create([
            'publication_id' => $target->id,
            'recommended_id' => $candidate->id,
            'similarity_score' => 0.6,
            'knowledge_overlap' => 1,
        ]);

        $this->get(route('publications.show', $target))
            ->assertOk()
            ->assertSee($candidate->title)
            ->assertSee('Rumpun topik terkait');
    }

    public function test_publication_detail_guides_users_when_no_related_publications_exist(): void
    {
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);
        $publication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Publikasi Tunggal',
            'author' => 'Penulis',
            'year' => 2026,
            'abstract' => 'Abstrak publikasi tanpa kandidat terkait.',
            'keywords' => 'unik',
        ]);

        $this->get(route('publications.show', $publication))
            ->assertOk()
            ->assertSee('Belum ada publikasi terkait')
            ->assertSee('Jelajahi katalog')
            ->assertSee(route('search'));
    }

    public function test_detail_page_keeps_internal_recommendation_scores_out_of_the_student_ui(): void
    {
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);
        $target = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Target Publication',
            'author' => 'Target Author',
            'year' => 2026,
            'abstract' => 'Target abstract text.',
            'keywords' => 'target abstract',
        ]);
        $candidate = Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Candidate Publication',
            'author' => 'Candidate Author',
            'year' => 2026,
            'abstract' => 'Candidate abstract text.',
            'keywords' => 'candidate abstract',
        ]);
        $recommendation = Recommendation::create([
            'publication_id' => $target->id,
            'recommended_id' => $candidate->id,
            'similarity_score' => 0.6,
            'scorer_version' => null,
        ]);

        $this->get(route('publications.show', $target))
            ->assertOk()
            ->assertDontSee('Skor lama belum diverifikasi')
            ->assertDontSee('Cosine similarity:');

        $recommendation->update(['scorer_version' => RecommendationScorer::VERSION]);

        $this->get(route('publications.show', $target))
            ->assertOk()
            ->assertDontSee('Cosine similarity:')
            ->assertDontSee('Skor lama belum diverifikasi');
    }

    public function test_a_download_is_only_available_when_explicitly_allowed(): void
    {
        Storage::fake('local');
        $publication = $this->makePublication();
        $file = PublicationFile::create([
            'publication_id' => $publication->id,
            'section' => 'full_document',
            'title' => 'Artikel Terbuka',
            'file_path' => 'publications_pdf/article.pdf',
            'access_type' => 'public',
            'visibility' => 'public',
            'allow_download' => true,
        ]);
        Storage::disk('local')->put($file->file_path, '%PDF-1.4 test');

        $this->get(route('file.akses', $file))->assertOk();
    }

    private function makePublication(): Publication
    {
        $container = Container::create([
            'name' => 'Repository Test',
            'type' => 'university',
        ]);

        return Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Dokumen Test',
            'author' => 'Penulis Test',
            'year' => 2026,
            'abstract' => 'Abstrak untuk pengujian akses berkas.',
            'keywords' => 'akses, dokumen',
        ]);
    }
}
