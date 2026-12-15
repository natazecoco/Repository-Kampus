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

class AutoTaggingBehaviorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget('topic_dictionary_mappings');
        Cache::forget('topic_dictionary_keyword_to_topic');
    }

    private function createPublication(array $attributes = []): Publication
    {
        $container = Container::create([
            'name' => 'Container Auto Tagging',
            'type' => 'university',
        ]);

        return Publication::create(array_merge([
            'container_id' => $container->id,
            'type' => 'article',
            'title' => 'Penelitian Sistem Informasi',
            'author' => 'Penulis Pengujian',
            'year' => 2026,
            'abstract' => 'Penelitian untuk pengujian auto tagging.',
            'keywords' => 'sistem informasi',
        ], $attributes));
    }

    private function createDictionaryAndTopic(string $keyword): Topic
    {
        $topic = Topic::create([
            'name' => ucfirst($keyword),
            'slug' => \Illuminate\Support\Str::slug($keyword),
            'is_active' => true,
        ]);

        TopicDictionary::create([
            'keyword' => $keyword,
            'target_topic' => $keyword,
        ]);

        return $topic;
    }

    public function test_at_01_title_keyword_creates_automatic_topic(): void
    {
        $topic = $this->createDictionaryAndTopic('robotika');

        $publication = $this->createPublication([
            'title' => 'Penerapan Robotika dalam Industri',
        ]);

        app(AutoTaggingService::class)->tag($publication);

        $this->assertDatabaseHas('publication_topic', [
            'publication_id' => $publication->id,
            'topic_id' => $topic->id,
            'is_auto' => true,
        ]);
    }

    public function test_at_02_keywords_and_abstract_can_reach_threshold(): void
    {
        $topic = $this->createDictionaryAndTopic('robotika');

        $publication = $this->createPublication([
            'title' => 'Penelitian Teknologi Industri',
            'keywords' => 'robotika',
            'abstract' => 'Penelitian robotika pada lingkungan industri.',
        ]);

        app(AutoTaggingService::class)->tag($publication);

        $this->assertDatabaseHas('publication_topic', [
            'publication_id' => $publication->id,
            'topic_id' => $topic->id,
            'is_auto' => true,
        ]);
    }

    public function test_at_03_keyword_below_threshold_does_not_create_topic(): void
    {
        $topic = $this->createDictionaryAndTopic('robotika');

        $publication = $this->createPublication([
            'title' => 'Penelitian Teknologi Industri',
            'keywords' => 'robotika',
            'abstract' => 'Penelitian bidang industri.',
        ]);

        app(AutoTaggingService::class)->tag($publication);

        $this->assertDatabaseMissing('publication_topic', [
            'publication_id' => $publication->id,
            'topic_id' => $topic->id,
        ]);
    }

    public function test_at_04_matching_child_topic_also_attaches_active_parent(): void
    {
        $parent = Topic::create([
            'name' => 'Teknologi',
            'slug' => 'teknologi',
            'is_active' => true,
        ]);

        $child = Topic::create([
            'name' => 'Robotika',
            'slug' => 'robotika',
            'parent_id' => $parent->id,
            'is_active' => true,
        ]);

        TopicDictionary::create([
            'keyword' => 'robotika',
            'target_topic' => 'robotika',
        ]);

        $publication = $this->createPublication([
            'title' => 'Penerapan Robotika dalam Industri',
        ]);

        app(AutoTaggingService::class)->tag($publication);

        $this->assertDatabaseHas('publication_topic', [
            'publication_id' => $publication->id,
            'topic_id' => $child->id,
            'is_auto' => true,
        ]);

        $this->assertDatabaseHas('publication_topic', [
            'publication_id' => $publication->id,
            'topic_id' => $parent->id,
            'is_auto' => true,
        ]);
    }

    public function test_at_05_old_automatic_topic_is_removed_when_content_changes(): void
    {
        $topic = $this->createDictionaryAndTopic('robotika');

        $publication = $this->createPublication([
            'title' => 'Penerapan Robotika dalam Industri',
        ]);

        $service = app(AutoTaggingService::class);

        $service->tag($publication);

        $this->assertDatabaseHas('publication_topic', [
            'publication_id' => $publication->id,
            'topic_id' => $topic->id,
            'is_auto' => true,
        ]);

        $publication->update([
            'title' => 'Penelitian Ekonomi dan Manajemen',
            'keywords' => 'ekonomi',
            'abstract' => 'Penelitian bidang manajemen.',
        ]);

        $service->tag($publication->fresh());

        $this->assertDatabaseMissing('publication_topic', [
            'publication_id' => $publication->id,
            'topic_id' => $topic->id,
        ]);
    }
}
