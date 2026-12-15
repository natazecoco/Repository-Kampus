<?php

namespace Tests\Feature;

use App\Jobs\GenerateRecommendations;
use App\Models\Container;
use App\Models\Publication;
use App\Models\Recommendation;
use App\Services\RecommendationScorer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class GenerateRecommendationsTest extends TestCase
{
    use RefreshDatabase;

    /** TC-21.01: Publikasi baru memicu penjadwalan rekomendasi untuk korpus terkait. */
    public function test_tc_21_01_creating_publication_dispatches_recommendation_jobs(): void
    {
        Bus::fake();

        $container = Container::create([
            'name' => 'Universitas Gunadarma',
            'type' => 'university',
        ]);

        $existing = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Publikasi yang Sudah Ada',
            'author' => 'Penulis Pertama',
            'year' => 2025,
            'abstract' => 'Abstrak publikasi lama.',
            'keywords' => 'publikasi lama',
        ]);

        Bus::fake();

        $newPublication = Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Publikasi Baru',
            'author' => 'Penulis Kedua',
            'year' => 2026,
            'abstract' => 'Abstrak publikasi baru.',
            'keywords' => 'publikasi baru',
        ]);

        Bus::assertDispatched(GenerateRecommendations::class, function (GenerateRecommendations $job) use ($existing): bool {
            return $job->publication->is($existing);
        });
        Bus::assertDispatched(GenerateRecommendations::class, function (GenerateRecommendations $job) use ($newPublication): bool {
            return $job->publication->is($newPublication);
        });
    }

    public function test_method_only_updates_do_not_queue_a_corpus_wide_recomputation(): void
    {
        Bus::fake();

        $container = Container::create([
            'name' => 'Universitas Gunadarma',
            'type' => 'university',
        ]);
        $publication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Sistem Informasi Akademik',
            'author' => 'Penulis',
            'year' => 2026,
            'abstract' => 'Abstrak sistem informasi.',
            'keywords' => 'sistem informasi',
        ]);

        Bus::fake();
        $publication->update(['research_method' => 'Kuantitatif']);

        Bus::assertNotDispatched(GenerateRecommendations::class);
    }

    public function test_text_updates_invalidate_corpus_and_queue_each_affected_target(): void
    {
        Bus::fake();

        $container = Container::create([
            'name' => 'Universitas Gunadarma',
            'type' => 'university',
        ]);
        $first = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Sistem Informasi Akademik',
            'author' => 'Penulis Pertama',
            'year' => 2026,
            'abstract' => 'Abstrak sistem akademik.',
            'keywords' => 'sistem informasi',
        ]);
        $second = Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Sistem Informasi Perpustakaan',
            'author' => 'Penulis Kedua',
            'year' => 2025,
            'abstract' => 'Abstrak sistem perpustakaan.',
            'keywords' => 'sistem informasi',
        ]);

        Bus::fake();
        Cache::forever('recommendation_corpus_version', 'previous-version');

        $second->update(['abstract' => 'Perubahan isi abstrak publikasi.']);

        $this->assertNotSame('previous-version', Cache::get('recommendation_corpus_version'));
        Bus::assertDispatchedTimes(GenerateRecommendations::class, 2);
    }

    public function test_it_saves_a_positive_recommendation_for_an_eligible_candidate(): void
    {
        $container = Container::create([
            'name' => 'Universitas Gunadarma',
            'type' => 'university',
        ]);

        $target = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Sistem Informasi Akademik',
            'author' => 'Penulis Target',
            'year' => 2026,
            'abstract' => 'Pengembangan sistem informasi akademik berbasis web.',
            'keywords' => 'sistem informasi, akademik, web',
        ]);

        $candidate = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Pengembangan Sistem Informasi Perpustakaan',
            'author' => 'Penulis Kandidat',
            'year' => 2026,
            'abstract' => 'Pengembangan sistem informasi perpustakaan berbasis web.',
            'keywords' => 'sistem informasi, perpustakaan, web',
        ]);

        // Dokumen ketiga membuat istilah bersama target dan kandidat
        // memiliki IDF positif, sehingga Cosine Similarity dapat dihitung.
        Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Biologi Molekuler',
            'author' => 'Penulis Lain',
            'year' => 2025,
            'abstract' => 'Penelitian genetika dan organisme.',
            'keywords' => 'biologi, genetika, organisme',
        ]);

        $job = new GenerateRecommendations($target);
        $job->handle();

        $recommendation = Recommendation::query()
            ->where('publication_id', $target->id)
            ->where('recommended_id', $candidate->id)
            ->first();

        $this->assertNotNull(
            $recommendation,
            'Job seharusnya menyimpan kandidat yang memiliki kemiripan konten positif.'
        );

        $this->assertGreaterThan(
            0,
            (float) $recommendation->similarity_score
        );
        $this->assertSame(RecommendationScorer::VERSION, $recommendation->scorer_version);

        $this->assertDatabaseMissing('recommendations', [
            'publication_id' => $target->id,
            'recommended_id' => $target->id,
        ]);
    }

    public function test_it_persists_only_the_top_twelve_candidates(): void
    {
        Bus::fake();

        $container = Container::create([
            'name' => 'Universitas Gunadarma',
            'type' => 'university',
        ]);
        $target = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Common Research Target',
            'author' => 'Penulis Target',
            'year' => 2026,
            'abstract' => 'Shared document content for recommendation.',
            'keywords' => 'shared topic',
        ]);

        for ($number = 1; $number <= 14; $number++) {
            Publication::create([
                'container_id' => $container->id,
                'type' => 'article',
                'title' => "Common Research Candidate {$number}",
                'author' => "Penulis {$number}",
                'year' => 2026,
                'abstract' => 'Shared document content for recommendation.',
                'keywords' => 'shared topic',
            ]);
        }

        Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Botany and Plant Biology',
            'author' => 'Penulis Lain',
            'year' => 2025,
            'abstract' => 'Plant taxonomy and botanical research.',
            'keywords' => 'botany, plants',
        ]);

        (new GenerateRecommendations($target))->handle();

        $this->assertSame(
            12,
            Recommendation::where('publication_id', $target->id)->count()
        );
    }

    /** TC-21.04: Publikasi tanpa kandidat lain tidak menghasilkan rekomendasi. */
    public function test_tc_21_04_publication_without_candidates_finishes_without_recommendations(): void
    {
        $container = Container::create([
            'name' => 'Universitas Gunadarma',
            'type' => 'university',
        ]);

        $target = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Satu-satunya Publikasi',
            'author' => 'Penulis Tunggal',
            'year' => 2026,
            'abstract' => 'Publikasi ini tidak memiliki kandidat lain.',
            'keywords' => 'unik',
        ]);

        (new GenerateRecommendations($target))->handle();

        $this->assertDatabaseCount('recommendations', 0);
    }

    public function test_it_removes_old_recommendations_when_all_candidates_have_zero_similarity(): void
    {
        $container = Container::create([
            'name' => 'Universitas Gunadarma',
            'type' => 'university',
        ]);

        $target = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Sistem Informasi Akademik',
            'author' => 'Penulis Target',
            'year' => 2026,
            'abstract' => 'Penelitian sistem informasi akademik.',
            'keywords' => 'akademik',
        ]);

        $oldCandidate = Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Penelitian Biologi',
            'author' => 'Penulis Lain',
            'year' => 2020,
            'abstract' => 'Penelitian biologi molekuler.',
            'keywords' => 'biologi',
        ]);

        Recommendation::create([
            'publication_id' => $target->id,
            'recommended_id' => $oldCandidate->id,
            'similarity_score' => 0.5,
            'knowledge_overlap' => 0,
        ]);

        $job = new GenerateRecommendations($target);
        $job->handle();

        $this->assertDatabaseMissing('recommendations', [
            'publication_id' => $target->id,
            'recommended_id' => $oldCandidate->id,
        ]);
    }
}
