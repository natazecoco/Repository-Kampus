<?php

namespace Tests\Feature;

use App\Jobs\GenerateRecommendations;
use App\Models\Container;
use App\Models\Publication;
use App\Models\Recommendation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenerateRecommendationsTest extends TestCase
{
    use RefreshDatabase;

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

        $job = new GenerateRecommendations($target);
        $job->handle();

        $recommendation = Recommendation::query()
            ->where('publication_id', $target->id)
            ->where('recommended_id', $candidate->id)
            ->first();

        $this->assertNotNull(
            $recommendation,
            'Job seharusnya menyimpan kandidat yang memenuhi kriteria.'
        );

        $this->assertGreaterThan(
            0,
            (float) $recommendation->similarity_score
        );

        $this->assertDatabaseMissing('recommendations', [
            'publication_id' => $target->id,
            'recommended_id' => $target->id,
        ]);
    }

    public function test_it_removes_old_recommendations_when_no_candidates_are_found(): void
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
