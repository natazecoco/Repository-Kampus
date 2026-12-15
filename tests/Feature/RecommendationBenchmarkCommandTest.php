<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecommendationBenchmarkCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_benchmark_command_runs_without_writing_recommendations(): void
    {
        $this->artisan('repo:benchmark-rekomendasi', [
            '--candidates' => 10,
            '--iterations' => 1,
        ])
            ->expectsOutputToContain('Benchmark 10 kandidat x 1 iterasi.')
            ->assertExitCode(0);

        $this->assertDatabaseCount('recommendations', 0);
    }
}
