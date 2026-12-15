<?php

namespace Tests\Feature\BlackBox;

use App\Models\Container;
use App\Models\Publication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogDisplayBlackBoxTest extends TestCase
{
    use RefreshDatabase;

    /** TC-01.01: Halaman utama menampilkan daftar publikasi yang tersedia. */
    public function test_tc_01_01_home_page_displays_available_publications(): void
    {
        $container = Container::create([
            'name' => 'Sumber Katalog Pengujian',
            'type' => 'university',
        ]);

        $publication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Publikasi yang Tampil di Katalog',
            'author' => 'Penulis Katalog',
            'year' => 2025,
            'abstract' => 'Abstrak untuk memastikan katalog menampilkan publikasi.',
            'keywords' => 'katalog, publikasi',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($publication->title)
            ->assertSee($publication->author);
    }
}
