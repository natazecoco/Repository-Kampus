<?php

namespace App\Console\Commands;

use App\Models\Publication;
use App\Services\RecommendationScorer;
use Illuminate\Console\Command;

class BenchmarkRecommendations extends Command
{
    protected $signature = 'repo:benchmark-rekomendasi
        {--candidates=1000 : Jumlah kandidat sintetis per iterasi}
        {--iterations=3 : Jumlah pengukuran yang dijalankan}';

    protected $description = 'Mengukur pemeringkatan rekomendasi dengan kandidat sintetis tanpa mengubah data.';

    public function handle(RecommendationScorer $scorer): int
    {
        $candidateCount = max(1, (int) $this->option('candidates'));
        $iterations = max(1, (int) $this->option('iterations'));

        $target = new Publication([
            'title' => 'Publikasi target rekomendasi',
            'keywords' => 'sistem informasi machine learning',
            'abstract' => 'Pengembangan sistem informasi dengan machine learning untuk rekomendasi.',
        ]);
        $target->setAttribute('id', -1);

        $candidates = [];
        for ($index = 1; $index <= $candidateCount; $index++) {
            $candidate = new Publication([
                'title' => "Publikasi kandidat {$index}",
                'keywords' => 'sistem informasi',
                'abstract' => 'Pengembangan sistem informasi menggunakan pembelajaran mesin.',
            ]);
            $candidate->setAttribute('id', -100000 - $index);
            $candidates[] = $candidate;
        }

        $elapsedSamples = [];
        $memoryPeak = 0;
        $returnCount = 0;

        $this->info("Benchmark {$candidateCount} kandidat x {$iterations} iterasi.");

        for ($iteration = 1; $iteration <= $iterations; $iteration++) {
            gc_collect_cycles();
            $startedAt = hrtime(true);
            $memoryBefore = memory_get_usage(true);

            $result = $scorer->scoreCandidates($target, $candidates, limit: 12);

            $elapsedSeconds = (hrtime(true) - $startedAt) / 1_000_000_000;
            $elapsedSamples[] = $elapsedSeconds;
            $memoryPeak = max($memoryPeak, memory_get_peak_usage(true) - $memoryBefore);
            $returnCount = count($result);

            $this->line(sprintf(
                'Iterasi %d: %0.3f detik, %d hasil.',
                $iteration,
                $elapsedSeconds,
                count($result)
            ));
        }

        sort($elapsedSamples);
        $medianIndex = intdiv(count($elapsedSamples), 2);
        $medianSeconds = $elapsedSamples[$medianIndex];
        $throughput = $medianSeconds > 0
            ? round($candidateCount / $medianSeconds)
            : 0;

        $this->newLine();
        $this->table(
            ['Ukuran', 'Median', 'Kandidat/detik', 'Memori puncak tambahan', 'Hasil teratas'],
            [[
                number_format($candidateCount),
                sprintf('%0.3f detik', $medianSeconds),
                number_format($throughput),
                $this->formatBytes($memoryPeak),
                $returnCount,
            ]]
        );
        $this->comment('Benchmark memakai data sintetis dan tidak menulis data publikasi/rekomendasi.');

        return self::SUCCESS;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return sprintf('%0.1f MiB', $bytes / 1048576);
        }

        if ($bytes >= 1024) {
            return sprintf('%0.1f KiB', $bytes / 1024);
        }

        return "{$bytes} byte";
    }
}
