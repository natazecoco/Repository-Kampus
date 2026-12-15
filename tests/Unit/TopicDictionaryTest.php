<?php

namespace Tests\Unit;

use App\Models\TopicDictionary;
use Database\Seeders\TopicDictionaryTransferSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TopicDictionaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_topic_dictionary_forgets_cached_mappings(): void
    {
        Cache::put('topic_dictionary_mappings', ['stale' => ['old']], 60);
        Cache::forever('recommendation_corpus_version', 'previous-version');

        TopicDictionary::create([
            'keyword' => 'machine learning',
            'target_topic' => 'Artificial Intelligence',
        ]);

        $this->assertFalse(Cache::has('topic_dictionary_mappings'));
        $this->assertNotSame('previous-version', Cache::get('recommendation_corpus_version'));
    }

    public function test_transfer_seeder_supplies_a_default_dictionary_when_config_is_empty(): void
    {
        config()->set('topic_dictionary.mappings', null);

        (new TopicDictionaryTransferSeeder)->run();

        $this->assertDatabaseHas('topic_dictionaries', [
            'keyword' => 'machine learning',
            'target_topic' => 'machine learning',
        ]);
        $this->assertDatabaseHas('topic_dictionaries', [
            'keyword' => 'ml',
            'target_topic' => 'machine learning',
        ]);
    }

    public function test_transfer_seeder_preserves_existing_curated_targets(): void
    {
        config()->set('topic_dictionary.mappings', [
            'machine learning' => ['ml'],
        ]);

        TopicDictionary::create([
            'keyword' => 'ml',
            'target_topic' => 'Kecerdasan Buatan',
        ]);

        (new TopicDictionaryTransferSeeder)->run();

        $this->assertDatabaseHas('topic_dictionaries', [
            'keyword' => 'ml',
            'target_topic' => 'Kecerdasan Buatan',
        ]);
    }
}
