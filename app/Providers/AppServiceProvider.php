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
        Publication::observe(PublicationObserver::class);

        Livewire::setScriptRoute(
            fn ($handle) => Route::get('/livewire-assets/livewire.js', $handle),
        );
    }
}
