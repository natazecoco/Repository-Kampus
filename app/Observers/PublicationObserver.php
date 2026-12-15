<?php

namespace App\Observers;

use App\Jobs\GenerateRecommendations;
use App\Models\Publication;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PublicationObserver
{
    public function created(Publication $publication): void
    {
        $this->dispatchAffectedTargets($publication);
    }

    public function updated(Publication $publication): void
    {
        if (! $publication->wasChanged(['title', 'keywords', 'abstract'])) {
            return;
        }

        $this->dispatchAffectedTargets($publication);
    }

    public function deleted(Publication $publication): void
    {
        if (! Schema::hasTable('publication_topic') || ! Schema::hasTable('recommendations')) {
            return;
        }

        Cache::forever('recommendation_corpus_version', Str::uuid()->toString());

        foreach (Publication::query()->cursor() as $target) {
            GenerateRecommendations::dispatch($target)->afterCommit();
        }
    }

    private function dispatchAffectedTargets(Publication $publication): void
    {
        if (! Schema::hasTable('publication_topic') || ! Schema::hasTable('recommendations')) {
            return;
        }

        Cache::forever('recommendation_corpus_version', Str::uuid()->toString());

        foreach (Publication::query()->where('id', '!=', $publication->id)->cursor() as $target) {
            GenerateRecommendations::dispatch($target)->afterCommit();
        }

        GenerateRecommendations::dispatch($publication)->afterCommit();
    }
}
