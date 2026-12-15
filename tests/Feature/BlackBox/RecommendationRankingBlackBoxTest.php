<?php

namespace Tests\Feature\BlackBox;

use App\Jobs\GenerateRecommendations;
use App\Models\Container;
use App\Models\Publication;
use App\Models\Recommendation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class RecommendationRankingBlackBoxTest extends TestCase
{
    use RefreshDatabase;

    /** TC-21.02: Kandidat disimpan mengikuti urutan skor dari tertinggi ke terendah. */
    public function test_tc_21_02_recommendations_are_ranked_by_score_descending(): void
    {
        Bus::fake();
        Cache::flush();

        $container = Container::create([
            'name' => 'Sumber Rekomendasi Pengujian',
            'type' => 'university',
        ]);

        $target = $this->publication($container, [
            'title' => 'Alpha Beta Gamma Delta Epsilon Research',
            'abstract' => 'alpha beta gamma delta epsilon research',
            'keywords' => 'alpha beta gamma delta epsilon',
        ]);

        $closest = $this->publication($container, [
            'type' => 'article',
            'title' => 'Alpha Beta Gamma Delta Epsilon Research',
            'abstract' => 'alpha beta gamma delta epsilon research',
            'keywords' => 'alpha beta gamma delta epsilon',
        ]);

        $partial = $this->publication($container, [
            'type' => 'article',
            'title' => 'Alpha Beta Research',
            'abstract' => 'alpha beta research',
            'keywords' => 'alpha beta',
        ]);

        $this->publication($container, [
            'type' => 'article',
            'title' => 'Quantum Biology Botany',
            'abstract' => 'quantum biology botany taxonomy',
            'keywords' => 'quantum biology botany',
        ]);

        Cache::flush();
        (new GenerateRecommendations($target))->handle();

        $ranked = Recommendation::query()
            ->where('publication_id', $target->id)
            ->orderBy('id')
            ->get();

        $this->assertGreaterThanOrEqual(2, $ranked->count());
        $scores = $ranked->pluck('similarity_score')->map(fn ($score) => (float) $score)->all();
        $sortedScores = $scores;
        rsort($sortedScores, SORT_NUMERIC);

        $this->assertSame($sortedScores, $scores, 'Urutan penyimpanan rekomendasi harus mengikuti skor menurun.');
        $this->assertSame($closest->id, $ranked->first()->recommended_id);
        $this->assertGreaterThan(
            (float) $ranked->last()->similarity_score,
            (float) $ranked->first()->similarity_score
        );
    }

    /** TC-21.03: Hasil lama diganti dan maksimal 12 kandidat positif teratas disimpan. */
    public function test_tc_21_03_job_replaces_old_results_with_top_twelve_positive_candidates(): void
    {
        Bus::fake();
        Cache::flush();

        $container = Container::create([
            'name' => 'Sumber Penggantian Rekomendasi',
            'type' => 'university',
        ]);

        $target = $this->publication($container, [
            'title' => 'Shared Retrieval Recommendation Research',
            'abstract' => 'shared retrieval recommendation research systems',
            'keywords' => 'shared retrieval recommendation systems',
        ]);

        $staleCandidate = $this->publication($container, [
            'type' => 'article',
            'title' => 'Old Stale Candidate',
            'abstract' => 'obsolete unrelated candidate',
            'keywords' => 'obsolete unrelated',
        ]);

        Recommendation::create([
            'publication_id' => $target->id,
            'recommended_id' => $staleCandidate->id,
            'similarity_score' => 0.75,
            'knowledge_overlap' => 0,
        ]);

        for ($number = 1; $number <= 14; $number++) {
            $this->publication($container, [
                'type' => 'article',
                'title' => "Shared Retrieval Candidate {$number}",
                'abstract' => 'shared retrieval recommendation research systems',
                'keywords' => 'shared retrieval recommendation systems',
            ]);
        }

        $this->publication($container, [
            'type' => 'article',
            'title' => 'Completely Unrelated Botany',
            'abstract' => 'botany taxonomy plants specimen',
            'keywords' => 'botany taxonomy plants',
        ]);

        Cache::flush();
        (new GenerateRecommendations($target))->handle();

        $recommendations = Recommendation::query()
            ->where('publication_id', $target->id)
            ->get();

        $this->assertCount(12, $recommendations);
        $this->assertFalse(
            $recommendations->contains('recommended_id', $staleCandidate->id),
            'Rekomendasi lama harus diganti oleh hasil perhitungan terbaru.'
        );
        $this->assertTrue(
            $recommendations->every(fn (Recommendation $recommendation): bool => (float) $recommendation->similarity_score > 0),
            'Hanya kandidat dengan skor positif yang boleh disimpan.'
        );
    }

    private function publication(Container $container, array $attributes = []): Publication
    {
        return Publication::create(array_merge([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Publikasi Pengujian',
            'author' => 'Penulis Pengujian',
            'year' => 2026,
            'abstract' => 'Abstrak publikasi pengujian.',
            'keywords' => 'pengujian',
        ], $attributes));
    }
}
