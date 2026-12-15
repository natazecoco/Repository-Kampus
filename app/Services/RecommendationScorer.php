<?php

namespace App\Services;

use App\Models\Publication;
use App\Models\Topic;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RecommendationScorer
{
    private const CANDIDATE_CHUNK_SIZE = 200;

    public const VERSION = 'tfidf-global-idf-cosine-v1';

    private TextPreprocessor $preprocessor;

    public function __construct(TextPreprocessor $preprocessor)
    {
        $this->preprocessor = $preprocessor;
    }

    /**
     * Menghitung kemiripan konten kandidat publikasi terhadap target.
     * Skor utama hanya menggunakan TF-IDF dan Cosine Similarity.
     * Knowledge Overlap dikembalikan sebagai informasi pendukung.
     */
    public function scoreCandidates(Publication $target, iterable $candidates, ?int $limit = null): array
    {
        if ($limit !== null && $limit < 1) {
            return [];
        }

        $candidateChunks = $this->candidateChunks($candidates, $target->getKey());
        $candidateChunks->rewind();

        if (! $candidateChunks->valid()) {
            return [];
        }

        [$tf, $idf] = $this->getGlobalCorpusVectors();
        $targetVector = $this->buildDocumentVector($target, $idf);
        $tfidf = $tf;
        $targetVector = $tfidf[$target->id] ?? $targetVector;

        $targetContext = $this->topicContextsForPublications(collect([$target]))[$target->id] ?? [];
        $normTarget = 0;

        foreach ($targetVector as $targetValue) {
            $normTarget += pow($targetValue, 2);
        }

        $normTarget = sqrt($normTarget);

        $scores = [];

        foreach ($candidateChunks as $candidateCollection) {
            $topicContexts = $this->topicContextsForPublications($candidateCollection);

            foreach ($candidateCollection as $candidate) {
                $candidateVector = $tfidf[$candidate->id] ?? $this->buildDocumentVector($candidate, $idf);

                $dotProduct = 0;
                $normCandidate = 0;

                foreach ($targetVector as $word => $targetValue) {
                    $candidateValue = $candidateVector[$word] ?? 0;
                    $dotProduct += $targetValue * $candidateValue;
                    $normCandidate += pow($candidateValue, 2);
                }

                foreach ($candidateVector as $word => $candidateValue) {
                    if (! isset($targetVector[$word])) {
                        $normCandidate += pow($candidateValue, 2);
                    }
                }

                $normCandidate = sqrt($normCandidate);

                $denominator = $normTarget * $normCandidate;

                $textSimilarity = $denominator <= 0.0
                    ? 0.0
                    : $dotProduct / $denominator;

                // Knowledge Overlap hanya menjadi informasi pendukung.
                $candidateContext = $topicContexts[$candidate->id] ?? [];

                $knowledgeOverlap = count(
                    array_intersect($targetContext, $candidateContext)
                );

                // Skor rekomendasi utama hanya berdasarkan Cosine Similarity.
                $finalScore = min(1.0, max(0.0, $textSimilarity));

                $scores[] = [
                    'publication' => $candidate,
                    'score' => round($finalScore, 4),
                    'text_similarity' => round($textSimilarity, 4),
                    'knowledge_overlap' => $knowledgeOverlap,
                ];
            }

            if ($limit !== null && count($scores) > $limit * 2) {
                usort(
                    $scores,
                    fn ($left, $right) => $right['score'] <=> $left['score']
                );
                $scores = array_slice($scores, 0, $limit);
            }
        }

        usort(
            $scores,
            fn ($left, $right) => $right['score'] <=> $left['score']
        );

        return $limit === null ? $scores : array_slice($scores, 0, $limit);
    }

    public function knowledgeOverlap(Publication $target, Publication $candidate): int
    {
        $targetTopics = $target->topics()->pluck('topics.id')->all();
        $candidateTopics = $candidate->topics()->pluck('topics.id')->all();

        $targetContext = $this->expandTopicContextIds($targetTopics);
        $candidateContext = $this->expandTopicContextIds($candidateTopics);

        return count(array_intersect($targetContext, $candidateContext));
    }

    private function prepareText(Publication $publication): string
    {
        return $this->preprocessor->process($this->getRawText($publication));
    }

    /**
     * @return \Generator<int, Collection<int, Publication>>
     */
    private function candidateChunks(iterable $candidates, int|string|null $targetId): \Generator
    {
        $chunk = [];

        foreach ($candidates as $candidate) {
            if (! $candidate instanceof Publication || $candidate->id === $targetId) {
                continue;
            }

            $chunk[] = $candidate;

            if (count($chunk) === self::CANDIDATE_CHUNK_SIZE) {
                yield collect($chunk);
                $chunk = [];
            }
        }

        if ($chunk !== []) {
            yield collect($chunk);
        }
    }

    private function getGlobalCorpusVectors(): array
    {
        $corpusVersion = Publication::query()
            ->selectRaw('COUNT(*) as publication_count, COALESCE(MAX(updated_at), ? ) as latest_update', ['1970-01-01 00:00:00'])
            ->first();

        $count = (int) ($corpusVersion?->publication_count ?? 0);
        $latestUpdate = (string) ($corpusVersion?->latest_update ?? '1970-01-01');
        $changeVersion = Cache::get('recommendation_corpus_version', 'initial');
        $cacheKey = 'recommendation_corpus_vectors:'.self::VERSION.':'.$count.':'.sha1($latestUpdate.':'.$changeVersion);

        return Cache::remember($cacheKey, now()->addHour(), function () use ($count): array {
            $df = [];
            $columns = ['id', 'title', 'keywords', 'abstract'];

            Publication::query()
                ->select($columns)
                ->chunkById(200, function ($documents) use (&$df): void {
                    foreach ($documents as $document) {
                        $words = array_unique(array_filter(explode(' ', $this->prepareText($document))));

                        foreach ($words as $word) {
                            $df[$word] = ($df[$word] ?? 0) + 1;
                        }
                    }
                });

            $idf = [];

            foreach ($df as $word => $documentFrequency) {
                $idf[$word] = $documentFrequency > 0
                    ? log(max(1, $count) / $documentFrequency)
                    : 0.0;
            }

            $vectors = [];

            Publication::query()
                ->select($columns)
                ->chunkById(200, function ($documents) use (&$vectors, $idf): void {
                    foreach ($documents as $document) {
                        $words = array_filter(explode(' ', $this->prepareText($document)));
                        $totalWords = count($words);

                        if ($totalWords === 0) {
                            continue;
                        }

                        $wordCounts = array_count_values($words);
                        foreach ($wordCounts as $word => $frequency) {
                            $vectors[$document->id][$word] = ($frequency / $totalWords) * ($idf[$word] ?? 0);
                        }
                    }
                });

            return [$vectors, $idf];
        });
    }

    private function buildDocumentVector(Publication $publication, array $idf): array
    {
        $words = array_filter(explode(' ', $this->prepareText($publication)));
        if ($words === []) {
            return [];
        }

        $counts = array_count_values($words);
        $vector = [];

        foreach ($counts as $word => $count) {
            $vector[$word] = ($count / count($words)) * ($idf[$word] ?? 0);
        }

        return $vector;
    }

    private function getRawText(Publication $publication): string
    {
        $keywords = is_array($publication->keywords)
            ? implode(' ', $publication->keywords)
            : (string) $publication->keywords;

        return trim(implode(' ', array_filter([
            $publication->title ?? '',
            $keywords,
            $publication->abstract ?? '',
        ])));
    }

    private function expandTopicContextIds(array $topicIds): array
    {
        if (empty($topicIds)) {
            return [];
        }

        $topics = Topic::whereIn('id', $topicIds)
            ->with(['parent.parent', 'children'])
            ->get();

        $contextIds = [];

        foreach ($topics as $topic) {
            $contextIds[] = $topic->id;

            if ($topic->parent_id) {
                $contextIds[] = $topic->parent_id;
            }

            foreach ($topic->children as $child) {
                $contextIds[] = $child->id;
            }
        }

        return array_values(array_unique(array_filter($contextIds)));
    }

    /**
     * Build the same topic context used for overlap in a fixed number of
     * queries, regardless of the number of publications being ranked.
     *
     * @param  Collection<int, Publication>  $publications
     * @return array<int, array<int>>
     */
    private function topicContextsForPublications(Collection $publications): array
    {
        $publicationIds = $publications->pluck('id')->filter()->unique()->values();
        if ($publicationIds->isEmpty()) {
            return [];
        }

        $topicRows = DB::table('publication_topic')
            ->whereIn('publication_id', $publicationIds)
            ->get(['publication_id', 'topic_id']);

        if ($topicRows->isEmpty()) {
            return [];
        }

        $topics = Topic::query()
            ->whereIn('id', $topicRows->pluck('topic_id')->unique())
            ->with('children')
            ->get()
            ->keyBy('id');

        $contexts = [];

        foreach ($topicRows->groupBy('publication_id') as $publicationId => $rows) {
            $contextIds = [];

            foreach ($rows as $row) {
                $topic = $topics->get($row->topic_id);
                if (! $topic) {
                    continue;
                }

                $contextIds[] = $topic->id;

                if ($topic->parent_id) {
                    $contextIds[] = $topic->parent_id;
                }

                foreach ($topic->children as $child) {
                    $contextIds[] = $child->id;
                }
            }

            $contexts[(int) $publicationId] = array_values(array_unique($contextIds));
        }

        return $contexts;
    }
}
