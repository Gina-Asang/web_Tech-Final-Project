<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\PlatformNotification;
use App\Support\RecruitmentSchema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Throwable;

/**
 * Handles an individual's application history and secure CV uploads.
 * Business review actions are kept in BusinessJobPostingController.
 */
class JobApplicationController extends Controller
{
    public function index()
    {
        if (! Schema::hasTable('job_applications')) {
            return redirect()->route('dashboard')
                ->with('info', 'Application history will be available after the existing jobs schema is set up.');
        }

        $relations = ['posting.organisation.businessProfile'];
        if (RecruitmentSchema::canSubmitApplications()) {
            $relations = array_merge($relations, ['documents', 'stageHistory']);
        }
        $applications = auth()->user()->jobApplications()->with($relations)
            ->latest()
            ->paginate(10);

        return view('applications.index', [
            'applications' => $applications,
            'applicationWorkflowAvailable' => RecruitmentSchema::canSubmitApplications(),
        ]);
    }

    public function show(int $jobApplication)
    {
        if (! Schema::hasTable('job_applications')) {
            return redirect()->route('dashboard')
                ->with('info', 'Application history will be available after the existing jobs schema is set up.');
        }
        $jobApplication = JobApplication::findOrFail($jobApplication);
        abort_unless((int) $jobApplication->user_id === (int) auth()->id(), 404);
        if (! RecruitmentSchema::canSubmitApplications()) {
            return redirect()->route('applications.index')
                ->with('info', 'Application details are unavailable until the application schema is set up.');
        }
        $jobApplication->load([
            'posting.organisation.businessProfile',
            'documents',
            'stageHistory.changedBy',
        ]);

        return view('applications.show', compact('jobApplication'));
    }

    public function create(JobPosting $jobPosting)
    {
        $this->ensureOpen($jobPosting);

        if (! RecruitmentSchema::canSubmitApplications()) {
            return redirect()->route('opportunities.show', $jobPosting)
                ->with('info', 'Application submissions are temporarily unavailable until the recruitment schema update is approved.');
        }

        if (auth()->user()->jobApplications()->where('job_posting_id', $jobPosting->id)->exists()) {
            return redirect()->route('applications.index')
                ->with('info', 'You have already applied for this opportunity.');
        }

        $jobPosting->load('organisation.businessProfile');
        $user = auth()->user();
        $profile = $user->individualProfile;

        return view('opportunities.apply', compact('jobPosting', 'user', 'profile'));
    }

    public function store(Request $request, JobPosting $jobPosting)
    {
        $this->ensureOpen($jobPosting);
        abort_unless(
            RecruitmentSchema::canSubmitApplications(),
            503,
            'Application submissions are temporarily unavailable until the recruitment schema update is approved.'
        );

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'current_occupation' => ['nullable', 'string', 'max:255'],
            'education' => ['required', 'string', 'max:5000'],
            'work_experience' => ['required', 'string', 'max:8000'],
            'skills' => ['required', 'string', 'max:3000'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'github_url' => ['nullable', 'url', 'max:255'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'interest_reason' => ['required', 'string', 'min:20', 'max:3000'],
            'suitability_reason' => ['required', 'string', 'min:20', 'max:3000'],
            'availability' => ['required', 'string', 'max:255'],
            'expected_salary' => ['nullable', 'string', 'max:100'],
            'cv' => ['required', 'file', 'extensions:pdf,doc,docx', 'mimes:pdf,doc,docx', 'max:10240'],
            'cover_letter' => ['nullable', 'file', 'extensions:pdf,doc,docx', 'mimes:pdf,doc,docx', 'max:10240'],
            'certificates' => ['nullable', 'array', 'max:5'],
            'certificates.*' => ['file', 'extensions:pdf,doc,docx,jpg,jpeg,png', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
            'recommendation_letters' => ['nullable', 'array', 'max:5'],
            'recommendation_letters.*' => ['file', 'extensions:pdf,doc,docx,jpg,jpeg,png', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
            'supporting_documents' => ['nullable', 'array', 'max:5'],
            'supporting_documents.*' => ['file', 'extensions:pdf,doc,docx,jpg,jpeg,png', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ]);

        $storedPaths = [];

        try {
            $cv = $this->storePrivateUpload($request->file('cv'), 'cv');
            $storedPaths[] = $cv['path'];
            $documents = [];

            foreach ([
                'cover_letter' => 'cover_letter',
                'certificates' => 'certificate',
                'recommendation_letters' => 'recommendation_letter',
                'supporting_documents' => 'supporting_document',
            ] as $field => $documentType) {
                $files = $request->file($field);
                foreach (is_array($files) ? $files : array_filter([$files]) as $file) {
                    $document = $this->storePrivateUpload($file, $documentType);
                    $storedPaths[] = $document['path'];
                    $documents[] = $document;
                }
            }

            DB::transaction(function () use ($jobPosting, $validated, $cv, $documents) {
                // Locking the posting serializes repeat submissions for the same opportunity.
                $lockedPosting = JobPosting::whereKey($jobPosting->id)->lockForUpdate()->firstOrFail();
                $this->ensureOpen($lockedPosting);

                abort_if(
                    JobApplication::where('job_posting_id', $lockedPosting->id)
                        ->where('user_id', auth()->id())
                        ->exists(),
                    409,
                    'You have already applied for this opportunity.'
                );

                $application = JobApplication::create([
                    'job_posting_id' => $lockedPosting->id,
                    'user_id' => auth()->id(),
                    'cv_path' => $cv['path'],
                    'status' => 'submitted',
                    'applicant_name' => $validated['full_name'],
                    'applicant_email' => $validated['email'],
                    'applicant_phone' => $validated['phone'],
                    'address' => $validated['address'],
                    'city' => $validated['city'],
                    'country' => $validated['country'],
                    'current_occupation' => $validated['current_occupation'] ?? null,
                    'education' => $validated['education'],
                    'work_experience' => $validated['work_experience'],
                    'skills' => $validated['skills'],
                    'linkedin_url' => $validated['linkedin_url'] ?? null,
                    'github_url' => $validated['github_url'] ?? null,
                    'portfolio_url' => $validated['portfolio_url'] ?? null,
                    'interest_reason' => $validated['interest_reason'],
                    'suitability_reason' => $validated['suitability_reason'],
                    'availability' => $validated['availability'],
                    'expected_salary' => $validated['expected_salary'] ?? null,
                    'recruitment_stage' => 'submitted',
                    'stage_updated_at' => now(),
                ]);

                $application->stageHistory()->create([
                    'changed_by' => auth()->id(),
                    'old_stage' => null,
                    'new_stage' => 'submitted',
                ]);

                foreach ($documents as $document) {
                    $application->documents()->create($document);
                }

                PlatformNotification::create([
                    'user_id' => $lockedPosting->user_id,
                    'title' => 'New opportunity application',
                    'message' => auth()->user()->name . ' applied for "' . $lockedPosting->title . '".',
                    'link' => route('business.applications.show', $application),
                ]);
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return redirect()->route('applications.index')
            ->with('success', 'Your application has been submitted.');
    }

    /**
     * Stream an uploaded CV only to its applicant or the business that owns the posting.
     */
    public function cv(int $jobApplication)
    {
        abort_unless(Schema::hasTable('job_applications'), 503, 'Application documents are unavailable until the existing jobs schema is set up.');
        $jobApplication = JobApplication::findOrFail($jobApplication);
        $user = auth()->user();
        $jobApplication->load('posting');
        $isApplicant = (int) $jobApplication->user_id === (int) $user->id;
        $isPostingOwner = $user->isBusiness()
            && (int) $jobApplication->posting->user_id === (int) $user->id;

        abort_unless($isApplicant || $isPostingOwner, 403);
        abort_unless(Storage::disk('local')->exists($jobApplication->cv_path), 404);

        $extension = pathinfo($jobApplication->cv_path, PATHINFO_EXTENSION);
        $mimeType = Storage::disk('local')->mimeType($jobApplication->cv_path) ?: 'application/octet-stream';
        $disposition = $mimeType === 'application/pdf' ? 'inline' : 'attachment';

        return Storage::disk('local')->response(
            $jobApplication->cv_path,
            'application-' . $jobApplication->id . '.' . $extension,
            [
                'Content-Type' => $mimeType,
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
            $disposition
        );
    }

    private function ensureOpen(JobPosting $jobPosting): void
    {
        abort_unless(
            $jobPosting->status === 'open'
                && (! $jobPosting->deadline || $jobPosting->deadline->endOfDay()->isFuture()),
            404,
            'This opportunity is no longer accepting applications.'
        );
    }

    /**
     * Store applicant documents outside the public web root with a generated name.
     */
    private function storePrivateUpload(UploadedFile $file, string $documentType): array
    {
        $path = $file->storeAs(
            'job-applications/' . auth()->id(),
            Str::uuid() . '.' . $file->extension(),
            'local'
        );

        if (! $path) {
            throw new RuntimeException('An application document could not be stored.');
        }

        return [
            'document_type' => $documentType,
            'disk' => 'local',
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
        ];
    }
}
