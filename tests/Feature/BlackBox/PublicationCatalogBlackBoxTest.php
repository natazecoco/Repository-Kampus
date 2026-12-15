<?php

namespace Tests\Feature\BlackBox;

use App\Models\Container;
use App\Models\Publication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicationCatalogBlackBoxTest extends TestCase
{
    use RefreshDatabase;

    private function createPublication(array $attributes = []): Publication
    {
        $container = Container::firstOrCreate(
            ['name' => 'Sumber Pengujian'],
            ['type' => 'university'],
        );

        return Publication::create(array_merge([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Penelitian Sistem Informasi',
            'author' => 'Penulis Pengujian',
            'year' => 2024,
            'abstract' => 'Abstrak penelitian untuk pengujian black box.',
            'keywords' => 'sistem informasi, pengujian',
        ], $attributes));
    }

    /** TC-02.02: Pencarian menggunakan kata kunci yang tidak memiliki hasil. */
    public function test_tc_02_02_search_with_keyword_without_results(): void
    {
        $this->createPublication();

        $this->get(route('search', ['search' => 'kata-kunci-yang-tidak-ada-xyz']))
            ->assertOk()
            ->assertDontSee('Penelitian Sistem Informasi');
    }

    /** TC-03.03: Penyaringan berdasarkan jenis publikasi. */
    public function test_tc_03_03_filter_publications_by_publication_type(): void
    {
        $thesis = $this->createPublication(['title' => 'Publikasi Jenis Skripsi', 'type' => 'thesis']);
        $article = $this->createPublication(['title' => 'Publikasi Jenis Artikel', 'type' => 'article']);

        $this->get(route('search', ['type' => 'article']))
            ->assertOk()
            ->assertSee($article->title)
            ->assertDontSee($thesis->title);
    }

    /** TC-03.04: Penyaringan berdasarkan tahun terbit tertentu dan rentang tahun. */
    public function test_tc_03_04_filter_publications_by_year_and_year_range(): void
    {
        $older = $this->createPublication(['title' => 'Publikasi Tahun 2022', 'year' => 2022]);
        $middle = $this->createPublication(['title' => 'Publikasi Tahun 2024', 'year' => 2024]);
        $newer = $this->createPublication(['title' => 'Publikasi Tahun 2026', 'year' => 2026]);

        $this->get(route('search', ['year' => 2024]))
            ->assertOk()
            ->assertSee($middle->title)
            ->assertDontSee($older->title)
            ->assertDontSee($newer->title);

        $this->get(route('search', ['year_from' => 2023, 'year_to' => 2025]))
            ->assertOk()
            ->assertSee($middle->title)
            ->assertDontSee($older->title)
            ->assertDontSee($newer->title);
    }

    /** TC-04.01: Pengguna membuka halaman detail publikasi. */
    public function test_tc_04_01_publication_detail_page_is_accessible(): void
    {
        $publication = $this->createPublication();

        $this->get(route('publications.show', $publication))
            ->assertOk()
            ->assertSee($publication->title)
            ->assertSee($publication->author);
    }
}
