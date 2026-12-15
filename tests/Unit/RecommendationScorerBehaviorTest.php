<?php

namespace Tests\Unit;

use App\Models\Container;
use App\Models\Publication;
use App\Services\RecommendationScorer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class RecommendationScorerBehaviorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget('topic_dictionary_keyword_to_topic');
    }

    private function createPublication(array $attributes = []): Publication
    {
        $container = Container::create([
            'name' => 'Container Scorer Behavior',
            'type' => 'university',
        ]);

        return Publication::create(array_merge([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Machine Learning',
            'author' => 'Penulis Pengujian',
            'year' => 2026,
            'abstract' => 'Machine Learning',
            'keywords' => 'machine learning',
        ], $attributes));
    }

    public function test_rs_01_empty_candidates_return_empty_results(): void
    {
        $target = $this->createPublication();

        $results = app(RecommendationScorer::class)
            ->scoreCandidates($target, []);

        $this->assertSame([], $results);
    }

    public function test_rs_02_target_publication_is_not_recommended_to_itself(): void
    {
        $target = $this->createPublication();

        $candidate = $this->createPublication([
            'title' => 'Machine Learning',
            'abstract' => 'Machine Learning',
            'keywords' => 'machine learning',
        ]);

        $results = app(RecommendationScorer::class)
            ->scoreCandidates($target, [$target, $candidate]);

        $this->assertCount(1, $results);

        $this->assertSame(
            $candidate->id,
            $results[0]['publication']->id
        );
    }

    public function test_rs_03_more_similar_candidate_gets_higher_score(): void
    {
        $target = $this->createPublication();

        $strongCandidate = $this->createPublication([
            'title' => 'Machine Learning',
            'abstract' => 'Machine Learning',
            'keywords' => 'machine learning',
        ]);

        $weakCandidate = $this->createPublication([
            'title' => 'Machine Database',
            'abstract' => 'Machine Database',
            'keywords' => 'machine database',
        ]);

        $this->createPublication([
            'title' => 'Database Systems',
            'abstract' => 'Database Systems',
            'keywords' => 'database systems',
        ]);

        $results = app(RecommendationScorer::class)
            ->scoreCandidates($target, [
                $weakCandidate,
                $strongCandidate,
            ]);

        $this->assertCount(2, $results);

        $this->assertSame(
            $strongCandidate->id,
            $results[0]['publication']->id
        );

        $this->assertGreaterThan(
            $results[1]['score'],
            $results[0]['score']
        );
    }

    public function test_rs_04_zero_or_negative_limit_returns_empty_results(): void
    {
        $target = $this->createPublication();
        $candidate = $this->createPublication();

        $scorer = app(RecommendationScorer::class);

        $this->assertSame(
            [],
            $scorer->scoreCandidates($target, [$candidate], limit: 0)
        );

        $this->assertSame(
            [],
            $scorer->scoreCandidates($target, [$candidate], limit: -1)
        );
    }
}
