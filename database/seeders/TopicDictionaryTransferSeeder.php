<?php

namespace Database\Seeders;

use App\Models\TopicDictionary;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TopicDictionaryTransferSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Ambil data mappings dari file config lawas
        $mappings = config('topic_dictionary.mappings');

        if (! $mappings) {
            $mappings = [
                'machine learning' => ['ml', 'supervised learning', 'unsupervised learning', 'pembelajaran mesin'],
                'natural language processing' => ['nlp', 'pemrosesan bahasa alami', 'text mining'],
                'content-based filtering' => ['cbf', 'content based filtering', 'berbasis konten'],
                'collaborative filtering' => ['cf', 'pemfilteran kolaboratif'],
                'information retrieval' => ['semantic search', 'information search', 'pencarian informasi'],
                'tf-idf' => ['term frequency', 'inverse document frequency'],
                'cosine similarity' => ['cosine', 'cosinus'],
                'web development' => ['web', 'website', 'php', 'laravel', 'filament'],
                'mobile development' => ['android', 'flutter'],
                'computer vision' => ['penglihatan komputer', 'image processing', 'pengolahan citra'],
                'cybersecurity' => ['keamanan siber', 'network security', 'malware detection'],
            ];
        }

        $this->command?->info('Memulai transfer data dari config ke database...');

        // Gunakan database transaction agar aman, jika error data tidak masuk setengah
        DB::beginTransaction();

        try {
            $count = 0;

            foreach ($mappings as $targetTopic => $keywords) {

                // Normalisasi nama topik target (biar seragam lowercase, sesuai contoh config)
                $targetTopic = trim(strtolower($targetTopic));

                // Add defaults only when the keyword has not been curated yet.
                $entry = TopicDictionary::firstOrCreate(
                    ['keyword' => $targetTopic],
                    ['target_topic' => $targetTopic]
                );
                $count += (int) $entry->wasRecentlyCreated;

                foreach ($keywords as $keyword) {
                    $keyword = trim(strtolower($keyword));

                    if (empty($keyword)) {
                        continue;
                    }

                    $entry = TopicDictionary::firstOrCreate(
                        ['keyword' => $keyword],
                        ['target_topic' => $targetTopic]
                    );
                    $count += (int) $entry->wasRecentlyCreated;
                }
            }

            DB::commit();
            $this->command?->info("Berhasil menambahkan {$count} entri kamus.");

        } catch (\Exception $e) {
            DB::rollBack();
            $this->command?->error('Terjadi error saat transfer data: '.$e->getMessage());
        }
    }
}
