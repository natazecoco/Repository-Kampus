<?php

namespace Tests\Unit;

use App\Models\Container;
use App\Models\Publication;
use App\Services\RecommendationScorer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class RecommendationScorerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Mencegah cache TopicDictionary dari tes lain memengaruhi hasil.
        Cache::forget('topic_dictionary_keyword_to_topic');
    }

    public function test_cosine_similarity_returns_zero_when_all_tfidf_weights_are_zero(): void
    {
        $container = Container::create([
            'name' => 'Container Pengujian',
            'type' => 'university',
        ]);

        // Kedua publikasi sengaja memiliki teks identik.
        // Dengan N = 2 dan df = 2, IDF setiap term menjadi log(2/2) = 0.
        $target = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Machine Learning',
            'author' => 'Penulis Target',
            'year' => 2026,
            'abstract' => 'Machine Learning',
            'keywords' => 'machine learning',
        ]);

        $candidate = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Machine Learning',
            'author' => 'Penulis Kandidat',
            'year' => 2026,
            'abstract' => 'Machine Learning',
            'keywords' => 'machine learning',
        ]);

        $scorer = app(RecommendationScorer::class);

        $results = $scorer->scoreCandidates($target, [$candidate]);

        $this->assertCount(1, $results);

        // Norma kedua vektor TF-IDF adalah nol.
        // Cosine Similarity harus dikembalikan sebagai 0.0,
        // bukan menyebabkan DivisionByZeroError.
        $this->assertSame(0.0, $results[0]['text_similarity']);
    }

    public function test_cosine_similarity_returns_one_for_identical_documents_with_an_unrelated_candidate(): void
    {
        $container = Container::create([
            'name' => 'Container Pengujian',
            'type' => 'university',
        ]);

        $target = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Machine Learning',
            'author' => 'Penulis Target',
            'year' => 2026,
            'abstract' => 'Machine Learning',
            'keywords' => 'machine learning',
        ]);

        $candidate = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Machine Learning',
            'author' => 'Penulis Kandidat',
            'year' => 2026,
            'abstract' => 'Machine Learning',
            'keywords' => 'machine learning',
        ]);

        $unrelatedCandidate = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Database Systems',
            'author' => 'Penulis Lain',
            'year' => 2026,
            'abstract' => 'Database Systems',
            'keywords' => 'database systems',
        ]);

        $scorer = app(RecommendationScorer::class);

        $results = $scorer->scoreCandidates(
            $target,
            [$candidate, $unrelatedCandidate]
        );

        $resultsById = collect($results)->keyBy(
            fn ($result) => $result['publication']->id
        );

        $this->assertSame(
            1.0,
            $resultsById[$candidate->id]['text_similarity']
        );

        $this->assertSame(
            0.0,
            $resultsById[$unrelatedCandidate->id]['text_similarity']
        );
    }
}
