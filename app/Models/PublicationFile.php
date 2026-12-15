<?php

namespace App\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PublicationFile extends Model
{
    protected $guarded = [];

    protected $casts = [
        'allow_download' => 'boolean',
    ];

    public function publication()
    {
        return $this->belongsTo(Publication::class);
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        if ($user?->role === 'admin') {
            return true;
        }

        $effectiveVisibility = $this->visibility ?? ($this->access_type === 'public' ? 'public' : 'authenticated');

        return match ($effectiveVisibility) {
            'public' => true,
            'authenticated' => $user !== null,
            'admin' => $user?->role === 'admin',
            default => false,
        };
    }

    public function canBeDownloadedBy(?Authenticatable $user): bool
    {
        if ($user?->role === 'admin') {
            return true;
        }

        return $this->allow_download && $this->canBeViewedBy($user);
    }

    public function privateStoragePath(): ?string
    {
        $relativePath = str_replace('\\', '/', (string) $this->file_path);

        if (
            $relativePath === ''
            || str_starts_with($relativePath, '/')
            || str_contains($relativePath, "\0")
            || preg_match('#(^|/)\.{1,2}(/|$)#', $relativePath)
        ) {
            return null;
        }

        $disk = Storage::disk('local');
        $root = realpath($disk->path(''));
        $path = realpath($disk->path($relativePath));

        if (! $root || ! $path || ! is_file($path)) {
            return null;
        }

        $rootPrefix = rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

        if (strncasecmp($path, $rootPrefix, strlen($rootPrefix)) !== 0) {
            return null;
        }

        return $path;
    }

    public function isPublic(): bool
    {
        $effectiveVisibility = $this->visibility ?? ($this->access_type === 'public' ? 'public' : 'authenticated');

        return $effectiveVisibility === 'public';
    }

    public function isRestricted(): bool
    {
        return ! $this->isPublic();
    }

    public function getVisibilityLabelAttribute(): string
    {
        $effectiveVisibility = $this->visibility ?? ($this->access_type === 'public' ? 'public' : 'authenticated');

        return match ($effectiveVisibility) {
            'public' => 'Publik',
            'authenticated' => 'Mahasiswa (perlu masuk)',
            'admin' => 'Administrator saja',
            default => 'Terbatas',
        };
    }
}
