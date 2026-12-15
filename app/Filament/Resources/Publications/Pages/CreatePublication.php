<?php

namespace App\Filament\Resources\Publications\Pages;

use App\Filament\Resources\Publications\PublicationResource;
use Filament\Resources\Pages\CreateRecord;
use App\Services\AutoTaggingService;

class CreatePublication extends CreateRecord
{
    protected static string $resource = PublicationResource::class;

    protected function afterCreate(): void
    {
        $publication = $this->record;
        
        // Panggil service di sini, SETELAH Filament selesai menyimpan semuanya
        app(AutoTaggingService::class)->tag($publication);

        // Rekomputasi lintas target dijadwalkan oleh PublicationObserver.
    }
}
