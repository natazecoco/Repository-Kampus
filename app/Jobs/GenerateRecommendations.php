<?php

namespace App\Jobs;

use App\Models\Publication;
use App\Models\Recommendation;
use App\Services\RecommendationScorer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class GenerateRecommendations implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $publication;

    public function __construct(Publication $publication)
    {
        $this->publication = $publication;
    }

    public function handle(): void
    {
        $target = $this->publication;

        // The scorer only needs these fields; taxonomy context is loaded in batches there.
        $candidates = Publication::query()
            ->select(['id', 'title', 'keywords', 'abstract'])
            ->where('id', '!=', $target->id)
            ->lazyById(200);

        // Pemeringkatan utama menggunakan TF-IDF dan Cosine Similarity.
        $scorer = app(RecommendationScorer::class);
        $scoredCandidates = $scorer->scoreCandidates($target, $candidates, limit: 12);

        // Ganti hasil rekomendasi sebelumnya dengan hasil terbaru.
        DB::transaction(function () use ($target, $scoredCandidates): void {
            Recommendation::where('publication_id', $target->id)->delete();

            // Retain enough ranked candidates for both the similar and
            // complementary sections on the publication detail page.
            foreach ($scoredCandidates as $entry) {
                if ($entry['score'] <= 0) {
                    continue;
                }

                $recommendedPub = $entry['publication'];

                Recommendation::create([
                    'publication_id' => $target->id,
                    'recommended_id' => $recommendedPub->id,
                    'similarity_score' => $entry['score'],
                    'scorer_version' => RecommendationScorer::VERSION,
                    'knowledge_overlap' => $entry['knowledge_overlap'],
                ]);
            }
        });
    }
}
