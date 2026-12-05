<?php

namespace App\Http\Controllers;

use App\Models\PortfolioItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Streams portfolio files only after checking item visibility and ownership.
 *
 * New portfolio files live on the private local disk; this controller is the
 * only public-profile route that can return them to a customer.
 */
class PortfolioFileController extends Controller
{
    public function show(Request $request, PortfolioItem $portfolio)
    {
        $viewer = $request->user();
        $isOwner = $viewer && (int) $viewer->id === (int) $portfolio->user_id;

        abort_unless($portfolio->is_public || $isOwner, 404);
        abort_if(
            $viewer?->offersServices() && ! $isOwner,
            404
        );

        $documentPath = $portfolio->getAttribute('document_path');
        $path = $documentPath ?: $portfolio->image_path;
        abort_unless($path, 404);

        $diskName = $documentPath
            || $portfolio->getAttribute('image_disk') === 'local'
            || str_starts_with($path, 'sc-private-portfolio/')
            ? 'local'
            : 'public';
        $disk = Storage::disk($diskName);
        abort_unless($disk->exists($path), 404);

        $mimeType = $disk->mimeType($path);
        $allowedMimeTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
        abort_unless(in_array($mimeType, $allowedMimeTypes, true), 404);

        $stream = $disk->readStream($path);
        abort_unless(is_resource($stream), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $downloadName = (Str::slug($portfolio->title) ?: 'portfolio-file') . '.' . $extension;
        $disposition = HeaderUtils::makeDisposition(
            $request->boolean('download') ? 'attachment' : 'inline',
            $downloadName
        );

        return response()->stream(
            static function () use ($stream): void {
                try {
                    fpassthru($stream);
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            },
            200,
            [
                'Content-Type' => $mimeType,
                'Content-Disposition' => $disposition,
                'Content-Length' => $disk->size($path),
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }
}
