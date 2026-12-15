<?php

namespace App\Providers;

use App\Models\Publication;
use App\Observers\PublicationObserver;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Keep temporary uploads private when the default disk is public.
        if (config('livewire.temporary_file_upload.disk') === null) {
            config(['livewire.temporary_file_upload.disk' => 'local']);
        }

        Publication::observe(PublicationObserver::class);

        Livewire::setScriptRoute(
            fn ($handle) => Route::get('/livewire-assets/livewire-v2.js', $handle),
        );
    }
}
