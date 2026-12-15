<?php

namespace Tests\Unit;

use App\Models\Container;
use App\Models\Publication;
use App\Models\Topic;
use App\Models\TopicDictionary;
use App\Services\AutoTaggingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AutoTaggingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_skips_inactive_or_merged_topics_and_preserves_manual_topics(): void
    {
        Cache::forget('topic_dictionary_mappings');
        Cache::forget('topic_dictionary_keyword_to_topic');

        $container = Container::create([
            'name' => 'Container Pengujian',
            'type' => 'university',
        ]);

        $canonicalTopic = Topic::create([
            'name' => 'Metode Riset',
            'slug' => 'metode-riset',
            'is_active' => true,
        ]);

        $manualTopic = Topic::create([
            'name' => 'Topik Pilihan Admin',
            'slug' => 'topik-pilihan-admin',
            'is_active' => true,
        ]);

        Topic::create([
            'name' => 'Laravel',
            'slug' => 'laravel',
            'is_active' => false,
        ]);

        Topic::create([
            'name' => 'Machine Learning',
            'slug' => 'machine-learning',
            'is_active' => false,
            'merged_into' => $canonicalTopic->id,
        ]);

        TopicDictionary::create([
            'keyword' => 'laravel',
            'target_topic' => 'laravel',
        ]);

        TopicDictionary::create([
            'keyword' => 'machine learning',
            'target_topic' => 'machine learning',
        ]);

        $publication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Laravel dan Machine Learning untuk Repository',
            'author' => 'Penulis Pengujian',
            'year' => 2026,
            'abstract' => 'Implementasi aplikasi repository akademik.',
            'keywords' => 'laravel, machine learning',
        ]);
        $publication->topics()->attach($manualTopic->id, ['is_auto' => false]);

        app(AutoTaggingService::class)->tag($publication);

        $this->assertSame(
            [$manualTopic->id],
            $publication->topics()->pluck('topics.id')->all()
        );
        $this->assertFalse((bool) $publication->topics()->first()->pivot->is_auto);
    }
}
