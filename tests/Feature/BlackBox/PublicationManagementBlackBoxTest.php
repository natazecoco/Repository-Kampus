<?php

namespace Tests\Feature\BlackBox;

use App\Filament\Resources\Publications\Pages\CreatePublication;
use App\Filament\Resources\Publications\Pages\EditPublication;
use App\Filament\Resources\Publications\Pages\ListPublications;
use App\Models\Container;
use App\Models\Publication;
use App\Models\PublicationFile;
use App\Models\Topic;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PublicationManagementBlackBoxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Storage::fake('local');
        Bus::fake();
    }

    private function createContainer(): Container
    {
        return Container::create([
            'name' => 'Sumber Publikasi Pengujian',
            'type' => 'university',
            'identifier' => 'BB-PUB-001',
        ]);
    }

    private function createPublication(array $attributes = []): Publication
    {
        return Publication::create(array_merge([
            'container_id' => $this->createContainer()->id,
            'type' => 'article',
            'title' => 'Publikasi untuk Pengujian Admin',
            'author' => 'Penulis Pengujian',
            'year' => 2025,
            'abstract' => 'Abstrak publikasi yang digunakan untuk pengujian.',
            'keywords' => 'pengujian, repositori',
        ], $attributes));
    }

    private function createPublicationFile(Publication $publication, array $attributes = []): PublicationFile
    {
        Storage::disk('local')->put('publications_pdf/berkas-awal.pdf', '%PDF-1.4 test file');

        return PublicationFile::create(array_merge([
            'publication_id' => $publication->id,
            'section' => 'full_document',
            'title' => 'Dokumen Lengkap',
            'file_path' => 'publications_pdf/berkas-awal.pdf',
            'visibility' => 'authenticated',
            'allow_download' => false,
            'sort_order' => 0,
        ], $attributes));
    }

    /** TC-16.01: Administrator membuat publikasi beserta metadata melalui panel admin. */
    public function test_tc_16_01_admin_can_create_publication_with_metadata(): void
    {
        $container = $this->createContainer();

        Livewire::test(ListPublications::class)->assertOk();

        Livewire::test(CreatePublication::class)
            ->fillForm([
                'container_id' => $container->id,
                'type' => 'article',
                'title' => 'Artikel Black Box Baru',
                'author' => 'Penulis Black Box',
                'year' => 2025,
                'abstract' => 'Abstrak artikel untuk pengujian pembuatan publikasi.',
                'keywords' => ['black box', 'pengujian'],
                'research_method' => 'Kualitatif',
                'language' => 'id',
                'license' => 'Internal Use Only',
                'files' => [[
                    'section' => 'full_document',
                    'title' => 'Dokumen Lengkap',
                    'visibility' => 'public',
                    'allow_download' => false,
                    'file_path' => UploadedFile::fake()->create('artikel-black-box.pdf', 20, 'application/pdf'),
                ]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $publication = Publication::query()
            ->where('title', 'Artikel Black Box Baru')
            ->first();

        $this->assertNotNull($publication, 'Publikasi baru seharusnya tersimpan.');
        $this->assertSame('Penulis Black Box', $publication->author);
        $this->assertSame(2025, (int) $publication->year);
        $this->assertSame('Kualitatif', $publication->research_method);
    }

    /** TC-16.02: Administrator mengubah metadata publikasi dan relasi topiknya. */
    public function test_tc_16_02_admin_can_update_publication_metadata_and_topics(): void
    {
        $publication = $this->createPublication();
        $this->createPublicationFile($publication);
        $topic = Topic::create([
            'name' => 'Topik Pengujian Publikasi',
            'slug' => 'topik-pengujian-publikasi',
            'is_active' => true,
        ]);

        Livewire::test(EditPublication::class, ['record' => $publication->getRouteKey()])
            ->fillForm([
                'title' => 'Publikasi Admin Setelah Diperbarui',
                'author' => 'Penulis Setelah Diperbarui',
                'year' => 2026,
                'topics' => [$topic->id],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('publications', [
            'id' => $publication->id,
            'title' => 'Publikasi Admin Setelah Diperbarui',
            'author' => 'Penulis Setelah Diperbarui',
            'year' => 2026,
        ]);
        $this->assertDatabaseHas('publication_topic', [
            'publication_id' => $publication->id,
            'topic_id' => $topic->id,
        ]);
    }

    /** TC-16.03: Administrator mengunggah dan menghubungkan berkas ke publikasi. */
    public function test_tc_16_03_admin_can_upload_publication_file(): void
    {
        $publication = $this->createPublication();

        Livewire::test(EditPublication::class, ['record' => $publication->getRouteKey()])
            ->fillForm([
                'files' => [[
                    'section' => 'full_document',
                    'title' => 'Dokumen Lengkap Baru',
                    'visibility' => 'public',
                    'allow_download' => true,
                    'file_path' => UploadedFile::fake()->create('dokumen-baru.pdf', 25, 'application/pdf'),
                ]],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $file = PublicationFile::query()
            ->where('publication_id', $publication->id)
            ->where('title', 'Dokumen Lengkap Baru')
            ->first();

        $this->assertNotNull($file, 'Berkas harus tersimpan dan terhubung ke publikasi.');
        $this->assertNotEmpty($file->file_path);
        Storage::disk('local')->assertExists($file->file_path);
    }

    /** TC-17.01: Administrator mengubah dan menyimpan tingkat visibilitas berkas. */
    public function test_tc_17_01_admin_can_update_file_visibility(): void
    {
        $publication = $this->createPublication();
        $file = $this->createPublicationFile($publication);

        Livewire::test(EditPublication::class, ['record' => $publication->getRouteKey()])
            ->fillForm([
                'files' => [
                    'record-'.$file->id => [
                        'section' => $file->section,
                        'title' => $file->title,
                        'visibility' => 'admin',
                        'allow_download' => false,
                        'file_path' => $file->file_path,
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('publication_files', [
            'id' => $file->id,
            'visibility' => 'admin',
        ]);
    }

    /** TC-17.02: Administrator mengubah dan menyimpan izin unduh berkas. */
    public function test_tc_17_02_admin_can_update_file_download_permission(): void
    {
        $publication = $this->createPublication();
        $file = $this->createPublicationFile($publication, ['allow_download' => false]);

        Livewire::test(EditPublication::class, ['record' => $publication->getRouteKey()])
            ->fillForm([
                'files' => [
                    'record-'.$file->id => [
                        'section' => $file->section,
                        'title' => $file->title,
                        'visibility' => $file->visibility,
                        'allow_download' => true,
                        'file_path' => $file->file_path,
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('publication_files', [
            'id' => $file->id,
            'allow_download' => true,
        ]);
    }
}
