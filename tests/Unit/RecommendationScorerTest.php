<?php

namespace Tests\Unit;

use App\Models\Container;
use App\Models\Publication;
use App\Services\RecommendationScorer;
use App\Services\TextPreprocessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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

    public function test_global_corpus_statistics_are_used_even_when_only_one_candidate_is_passed(): void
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
            'title' => 'Machine Learning Database',
            'author' => 'Penulis Kandidat',
            'year' => 2026,
            'abstract' => 'Machine Learning',
            'keywords' => 'machine learning',
        ]);

        Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Database Systems',
            'author' => 'Penulis Lain',
            'year' => 2025,
            'abstract' => 'Database Systems',
            'keywords' => 'database',
        ]);

        $scorer = app(RecommendationScorer::class);
        $result = $scorer->scoreCandidates($target, [$candidate])[0];

        $this->assertLessThan(
            1.0,
            $result['text_similarity'],
            'IDF global harus melihat dokumen lain di luar subset kandidat.'
        );
        $this->assertGreaterThan(0.0, $result['text_similarity']);
    }

    public function test_limited_scoring_matches_the_full_ranking_across_candidate_chunks(): void
    {
        $container = Container::create([
            'name' => 'Container Pengujian',
            'type' => 'university',
        ]);
        $target = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Machine Learning for Retrieval',
            'author' => 'Penulis Target',
            'year' => 2026,
            'abstract' => 'Recommendation systems and machine learning.',
            'keywords' => 'machine learning, retrieval',
        ]);
        $candidate = Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Machine Learning for Recommendations',
            'author' => 'Penulis Kandidat',
            'year' => 2026,
            'abstract' => 'Recommendation systems and machine learning.',
            'keywords' => 'machine learning, recommendation',
        ]);
        Publication::create([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Botany and Plant Biology',
            'author' => 'Penulis Lain',
            'year' => 2025,
            'abstract' => 'Plant taxonomy and botanical research.',
            'keywords' => 'botany, plants',
        ]);

        $candidateGenerator = function () use ($candidate): \Generator {
            yield $candidate;

            for ($number = 1; $number <= 200; $number++) {
                yield new Publication([
                    'title' => "Unrelated subject {$number}",
                    'keywords' => "unrelated subject {$number}",
                    'abstract' => "Distinct topic {$number}",
                ]);
            }
        };

        $scorer = app(RecommendationScorer::class);
        $fullRanking = $scorer->scoreCandidates($target, $candidateGenerator());
        $limitedRanking = $scorer->scoreCandidates($target, $candidateGenerator(), limit: 12);

        $rankingSignature = fn (array $ranking): array => array_map(
            fn (array $entry): array => [
                $entry['publication']->getKey(),
                $entry['score'],
                $entry['text_similarity'],
                $entry['knowledge_overlap'],
            ],
            $ranking
        );

        $this->assertCount(201, $fullRanking);
        $this->assertCount(12, $limitedRanking);
        $this->assertSame(
            $rankingSignature(array_slice($fullRanking, 0, 12)),
            $rankingSignature($limitedRanking)
        );
    }

    public function test_topic_context_query_count_does_not_grow_with_candidate_count(): void
    {
        $container = Container::create([
            'name' => 'Container Pengujian',
            'type' => 'university',
        ]);

        $publications = collect(range(1, 6))->map(fn (int $number) => Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => "Unique research subject {$number}",
            'author' => "Researcher {$number}",
            'year' => 2026,
            'abstract' => "Distinct methodology and dataset {$number}",
            'keywords' => "unique subject dataset {$number}",
        ]));

        Cache::forget('topic_dictionary_keyword_to_topic');
        $preprocessor = app(TextPreprocessor::class);
        $preprocessor->process('warm up dictionary cache');
        $scorer = new RecommendationScorer($preprocessor);
        $connection = DB::connection();
        $connection->enableQueryLog();

        $scorer->scoreCandidates($publications->first(), $publications->slice(1, 2));
        $smallCandidateQueryCount = count($connection->getQueryLog());

        $connection->flushQueryLog();
        $scorer->scoreCandidates($publications->first(), $publications->slice(1));
        $largeCandidateQueryCount = count($connection->getQueryLog());
        $connection->disableQueryLog();

        $this->assertSame(
            $smallCandidateQueryCount,
            $largeCandidateQueryCount,
            'Topic-context query count should stay constant as candidates grow.'
        );
    }
}
