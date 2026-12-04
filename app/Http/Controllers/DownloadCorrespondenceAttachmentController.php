<?php

namespace App\Http\Controllers;

use App\Models\Correspondence;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadCorrespondenceAttachmentController extends Controller
{
    public function __invoke(Correspondence $correspondence): StreamedResponse
    {
        Gate::authorize('view', $correspondence);

        $path = $correspondence->attachment_path;
        $disk = Storage::disk('local');

        abort_unless($path && $disk->exists($path), 404);

        return $disk->download($path, 'surat-'.$correspondence->getKey().'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
