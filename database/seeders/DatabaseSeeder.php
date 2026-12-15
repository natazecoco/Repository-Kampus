<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed domain taxonomy and sample data for local development.
        // Administrator accounts must be provisioned separately.
        $this->call(TopicSeeder::class);
        $this->call(TopicDictionaryTransferSeeder::class);
    }
}
