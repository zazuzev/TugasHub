<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Satu-satunya jalur unduh file pengumpulan: file ada di storage privat, tanpa URL publik. */
class SubmissionDownloadController extends Controller
{
    public function __invoke(Submission $submission): StreamedResponse
    {
        Gate::authorize('download', $submission);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($submission->file_path), 404);

        return $disk->download($submission->file_path, $submission->original_filename, [
            'Content-Type' => $submission->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
