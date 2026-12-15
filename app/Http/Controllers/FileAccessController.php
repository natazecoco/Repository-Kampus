<?php

namespace App\Http\Controllers;

use App\Models\PublicationFile;
use Illuminate\Http\Request;

class FileAccessController extends Controller
{
    public function show(Request $request, PublicationFile $file)
    {
        // This legacy endpoint is used for downloads. Inline viewing is handled
        // by DocumentController so the two permissions stay independent.
        if (! $file->canBeDownloadedBy($request->user())) {
            abort(403, 'Anda tidak memiliki izin untuk mengunduh berkas ini.');
        }

        $path = $file->privateStoragePath();

        if (! $path) {
            abort(404, 'Berkas tidak ditemukan di server.');
        }

        $file->increment('downloads_count');

        return response()->download($path, $file->title.'.pdf');
    }
}
