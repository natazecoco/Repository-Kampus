<?php

namespace App\Console\Commands;

use App\Jobs\GenerateRecommendations;
use App\Models\Publication;
use App\Services\AutoTaggingService;
use App\Services\ResearchMethodDetector;
use Illuminate\Console\Command;

class ScanPublications extends Command
{
    private const CHUNK_SIZE = 200;

    protected $signature = 'repo:scan-ulang {--force-method : Timpa metode riset yang sudah ada jika terdeteksi metode baru}';

    protected $description = 'Pindai ulang publikasi untuk menerapkan tag topik induk dan mendeteksi metode penelitian.';

    public function handle(AutoTaggingService $taggingService, ResearchMethodDetector $methodDetector): int
    {
        $maxId = Publication::query()->max('id');

        if ($maxId === null) {
            $this->info('Tidak ada publikasi untuk dipindai ulang.');

            return self::SUCCESS;
        }

        $query = Publication::query()->where('id', '<=', $maxId);
        $publicationCount = (clone $query)->count();

        $this->info("Memulai pemindaian ulang untuk {$publicationCount} publikasi...");

        $bar = $this->output->createProgressBar($publicationCount);
        $bar->start();

        $updatedMethodsCount = 0;

        $query->chunkById(self::CHUNK_SIZE, function ($publications) use (
            $taggingService,
            $methodDetector,
            $bar,
            &$updatedMethodsCount
        ): void {
            foreach ($publications as $publication) {
                $taggingService->tag($publication);

                $keywords = is_array($publication->keywords)
                    ? implode(' ', $publication->keywords)
                    : (string) ($publication->keywords ?? '');
                $detectedMethod = $methodDetector->detect(
                    $publication->title,
                    $keywords,
                    $publication->abstract
                );

                if ($detectedMethod) {
                    $shouldOverwrite = $this->option('force-method');

                    if (empty($publication->research_method) || $shouldOverwrite) {
                        if ($publication->research_method !== $detectedMethod) {
                            $publication->research_method = $detectedMethod;
                            $publication->save();
                            $updatedMethodsCount++;
                        }
                    }
                }

                GenerateRecommendations::dispatch($publication)->afterCommit();
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine(2);

        $this->info('Pemindaian ulang selesai.');
        $this->info("Metode penelitian diperbarui pada {$updatedMethodsCount} publikasi.");
        $this->comment('Rekomendasi sedang diperbarui melalui antrean.');

        return self::SUCCESS;
    }
}
