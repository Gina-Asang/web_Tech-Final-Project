<?php

namespace App\Http\Controllers;

use App\Models\PortfolioItem;
use App\Models\ServiceImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class PortfolioController extends Controller
{
    private const PRIVATE_PATH_PREFIX = 'sc-private-portfolio/';
    private const MAX_IMAGE_KB = 5120;
    private const MAX_DOCUMENT_KB = 10240;

    public function index()
    {
        $userId = auth()->id();
        $workItems = PortfolioItem::where('user_id', $userId)
            ->latest()
            ->paginate(6, ['*'], 'work_page');
        $serviceImages = ServiceImage::with('service')
            ->whereHas('service', fn ($query) => $query->where('user_id', $userId))
            ->latest()
            ->paginate(6, ['*'], 'service_images_page');

        return view('portfolio.index', compact('workItems', 'serviceImages'));
    }

    public function create()
    {
        return view('portfolio.create', ['hasExistingFile' => false]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules($request, true));
        $uploadedFile = $this->storePrivateFile($request, (int) auth()->id());

        try {
            DB::transaction(fn () => PortfolioItem::create([
                'user_id' => auth()->id(),
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'skill_category' => $validated['skill_category'] ?? null,
                'image_path' => $uploadedFile['path'],
                'is_public' => $request->boolean('is_public'),
            ]));
        } catch (Throwable $exception) {
            $this->deleteFile('local', $uploadedFile['path']);
            throw $exception;
        }

        return redirect()
            ->route('portfolio.index')
            ->with('success', 'Work gallery item added.');
    }

    public function edit(PortfolioItem $portfolio)
    {
        $this->authorizeOwner($portfolio);

        return view('portfolio.edit', [
            'portfolio' => $portfolio,
            'hasExistingFile' => (bool) $portfolio->image_path,
        ]);
    }

    public function update(Request $request, PortfolioItem $portfolio)
    {
        $this->authorizeOwner($portfolio);
        $validated = $request->validate($this->rules($request, ! $portfolio->image_path));
        $originalPath = $portfolio->image_path;
        $originalDisk = $originalPath ? $this->diskFor($portfolio, $originalPath) : null;
        $uploadedFile = $request->hasFile('file')
            ? $this->storePrivateFile($request, (int) auth()->id())
            : null;
        $stagedPrivatePath = null;
        $replacementPath = $uploadedFile['path'] ?? $originalPath;

        try {
            if (! $uploadedFile
                && ! $request->boolean('is_public')
                && $originalPath
                && $originalDisk === 'public') {
                $stagedPrivatePath = $this->copyLegacyFileToPrivate($portfolio, $originalPath);
                $replacementPath = $stagedPrivatePath;
            }

            DB::transaction(function () use ($portfolio, $validated, $request, $replacementPath) {
                $portfolio->fill([
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'skill_category' => $validated['skill_category'] ?? null,
                    'image_path' => $replacementPath,
                    'is_public' => $request->boolean('is_public'),
                ]);

                if (! $portfolio->save()) {
                    throw new RuntimeException('The work gallery item could not be updated.');
                }
            });
        } catch (Throwable $exception) {
            if ($uploadedFile) {
                $this->deleteFile('local', $uploadedFile['path']);
            }
            if ($stagedPrivatePath) {
                $this->deleteFile('local', $stagedPrivatePath);
            }

            throw $exception;
        }

        if ($originalPath && $originalPath !== $replacementPath) {
            $this->deleteFile($originalDisk, $originalPath);
        }

        return redirect()
            ->route('portfolio.index')
            ->with('success', 'Work gallery item updated.');
    }

    public function destroy(PortfolioItem $portfolio)
    {
        $this->authorizeOwner($portfolio);
        $path = $portfolio->image_path;
        $disk = $path ? $this->diskFor($portfolio, $path) : null;

        DB::transaction(function () use ($portfolio) {
            if (! $portfolio->delete()) {
                throw new RuntimeException('The work gallery item could not be deleted.');
            }
        });

        if ($path && $disk) {
            $this->deleteFile($disk, $path);
        }

        return redirect()
            ->route('portfolio.index')
            ->with('success', 'Work gallery item deleted.');
    }

    private function rules(Request $request, bool $fileRequired): array
    {
        $uploadedFile = $request->file('file');
        $maxFileSize = $uploadedFile?->getMimeType() === 'application/pdf'
            ? self::MAX_DOCUMENT_KB
            : self::MAX_IMAGE_KB;

        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:3000'],
            'skill_category' => ['nullable', 'string', 'max:100'],
            'file' => [
                $fileRequired ? 'required' : 'nullable',
                'file',
                'extensions:jpg,jpeg,png,webp,pdf',
                'mimes:jpg,jpeg,png,webp,pdf',
                'mimetypes:image/jpeg,image/png,image/webp,application/pdf',
                'max:' . $maxFileSize,
            ],
            'is_public' => ['required', 'boolean'],
        ];
    }

    private function storePrivateFile(Request $request, int $userId): array
    {
        $file = $request->file('file');
        $extension = strtolower($file->extension());
        $path = $file->storeAs(
            self::PRIVATE_PATH_PREFIX . $userId,
            Str::uuid() . '.' . $extension,
            'local'
        );

        if ($path === false) {
            throw new RuntimeException('The uploaded work gallery file could not be stored.');
        }

        return ['path' => $path];
    }

    private function copyLegacyFileToPrivate(PortfolioItem $portfolio, string $path): string
    {
        $contents = Storage::disk('public')->get($path);
        if (! is_string($contents)) {
            throw new RuntimeException('The existing public portfolio file could not be read.');
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $privatePath = self::PRIVATE_PATH_PREFIX . $portfolio->user_id . '/' . Str::uuid() . '.' . $extension;
        if (! Storage::disk('local')->put($privatePath, $contents)) {
            throw new RuntimeException('The existing portfolio file could not be copied to private storage.');
        }

        return $privatePath;
    }

    private function diskFor(PortfolioItem $portfolio, string $path): string
    {
        return str_starts_with($path, self::PRIVATE_PATH_PREFIX)
            || $portfolio->getAttribute('image_disk') === 'local'
            ? 'local'
            : 'public';
    }

    private function deleteFile(string $disk, string $path): void
    {
        if (Storage::disk($disk)->exists($path) && ! Storage::disk($disk)->delete($path)) {
            throw new RuntimeException('A work gallery file could not be removed from storage.');
        }
    }

    private function authorizeOwner(PortfolioItem $portfolio): void
    {
        abort_unless((int) $portfolio->user_id === (int) auth()->id(), 403);
    }
}
