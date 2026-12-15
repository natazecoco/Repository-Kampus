<?php

namespace Tests\Feature;

use App\Jobs\GenerateRecommendations;
use App\Models\Container;
use App\Models\Publication;
use App\Models\Recommendation;
use App\Services\RecommendationScorer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class GenerateRecommendationsBehaviorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_gr_01_old_recommendation_is_replaced_by_new_positive_result(): void
    {
        $container = Container::create([
            'name' => 'Container Recommendation Behavior',
            'type' => 'university',
        ]);

        $target = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Sistem Informasi Akademik',
            'author' => 'Penulis Target',
            'year' => 2026,
            'abstract' => 'Pengembangan sistem informasi akademik berbasis web.',
            'keywords' => 'sistem informasi akademik web',
        ]);

        $oldCandidate = Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Analisis Biologi Molekuler',
            'author' => 'Penulis Lama',
            'year' => 2025,
            'abstract' => 'Penelitian genetika dan organisme.',
            'keywords' => 'biologi genetika organisme',
        ]);

        $newCandidate = Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Pengembangan Sistem Informasi Perpustakaan',
            'author' => 'Penulis Baru',
            'year' => 2026,
            'abstract' => 'Pengembangan sistem informasi perpustakaan berbasis web.',
            'keywords' => 'sistem informasi perpustakaan web',
        ]);

        Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Kajian Ekonomi Makro',
            'author' => 'Penulis Lain',
            'year' => 2025,
            'abstract' => 'Analisis inflasi dan perdagangan.',
            'keywords' => 'ekonomi inflasi perdagangan',
        ]);

        Recommendation::create([
            'publication_id' => $target->id,
            'recommended_id' => $oldCandidate->id,
            'similarity_score' => 0.5,
            'knowledge_overlap' => 0,
        ]);

        (new GenerateRecommendations($target))->handle();

        $this->assertDatabaseMissing('recommendations', [
            'publication_id' => $target->id,
            'recommended_id' => $oldCandidate->id,
        ]);

        $newRecommendation = Recommendation::query()
            ->where('publication_id', $target->id)
            ->where('recommended_id', $newCandidate->id)
            ->first();

        $this->assertNotNull($newRecommendation);

        $this->assertGreaterThan(
            0,
            (float) $newRecommendation->similarity_score
        );

        $this->assertSame(
            RecommendationScorer::VERSION,
            $newRecommendation->scorer_version
        );
    }
}
