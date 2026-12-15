<?php

namespace App\Filament\Resources\Publications\Pages;

use App\Filament\Resources\Publications\PublicationResource;
use App\Jobs\GenerateRecommendations;
use App\Services\AutoTaggingService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPublication extends EditRecord
{
    protected static string $resource = PublicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $publication = $this->record;

        // Jalankan tagging ulang setelah proses edit disimpan
        app(AutoTaggingService::class)->tag($publication);

        // Refresh this target when its topic relations changed without metadata edits.
        if (! $publication->wasChanged(['title', 'keywords', 'abstract'])) {
            GenerateRecommendations::dispatch($publication)->afterCommit();
        }
    }
}
