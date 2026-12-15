<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use App\Models\PublicationFile;

class DocumentController extends Controller
{
    public function publicationViewer(Publication $publication)
    {
        $files = $publication->files
            ->filter(fn (PublicationFile $file): bool => $file->canBeViewedBy(auth()->user()))
            ->values();

        abort_if($files->isEmpty(), 403, 'Anda tidak memiliki akses ke dokumen publikasi ini.');

        $file = $files->firstWhere('id', (int) request('file')) ?? $files->first();

        return view('pdf.viewer', compact('publication', 'files', 'file'));
    }

    public function stream(PublicationFile $file)
    {
        abort_unless($file->canBeViewedBy(auth()->user()), 403, 'Akses dokumen terbatas.');

        $path = $file->privateStoragePath();

        if (! $path) {
            abort(404, 'Berkas PDF tidak ditemukan di server.');
        }

        if ((bool) request()->query('download')) {
            abort_unless($file->canBeDownloadedBy(auth()->user()), 403, 'Pengunduhan tidak diizinkan.');

            return response()->download($path, $file->title.'.pdf');
        }

        $filename = $file->title ? ($file->title.'.pdf') : basename($file->file_path);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }
}
