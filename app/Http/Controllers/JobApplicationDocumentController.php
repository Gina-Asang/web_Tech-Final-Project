<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\JobApplicationDocument;
use App\Support\RecruitmentSchema;
use Illuminate\Support\Facades\Storage;

/**
 * Streams application attachments only to their applicant or the posting owner.
 */
class JobApplicationDocumentController extends Controller
{
    public function show(int $jobApplication, int $document)
    {
        abort_unless(
            RecruitmentSchema::canSubmitApplications(),
            503,
            'Application documents are unavailable until the application schema is set up.'
        );
        $jobApplication = JobApplication::findOrFail($jobApplication);
        $document = JobApplicationDocument::findOrFail($document);
        abort_unless((int) $document->job_application_id === (int) $jobApplication->id, 404);
        $jobApplication->load('posting');

        $user = auth()->user();
        $isApplicant = (int) $jobApplication->user_id === (int) $user->id;
        $isPostingOwner = $user->isBusiness()
            && (int) $jobApplication->posting->user_id === (int) $user->id;
        abort_unless($isApplicant || $isPostingOwner, 404);
        abort_unless($document->disk === 'local', 404);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        $extension = pathinfo($document->path, PATHINFO_EXTENSION);
        $inline = $document->mime_type === 'application/pdf'
            || str_starts_with($document->mime_type, 'image/');

        return Storage::disk('local')->response(
            $document->path,
            'application-' . $jobApplication->id . '-document-' . $document->id . ($extension ? '.' . $extension : ''),
            [
                'Content-Type' => $document->mime_type,
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
            $inline ? 'inline' : 'attachment'
        );
    }
}
