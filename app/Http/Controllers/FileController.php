<?php

namespace App\Http\Controllers;

use App\Support\ImageOptimizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    /**
     * Types safe to display inline. Anything else (HTML, SVG, scripts…) is
     * forced to download so it can never execute in the app's origin.
     */
    private const INLINE_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
        'application/pdf',
    ];

    /**
     * Serve a file from storage/app/public directly,
     * bypassing the need for the storage:link symlink.
     */
    public function show(Request $request, string $path)
    {
        if (str_contains($path, '..') || str_starts_with($path, '.thumbs') || ! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        // ?w=160|400|800 → a small WebP copy (made once, then reused) for avatars, lists and photo grids
        if ($width = (int) $request->query('w')) {
            $thumb = ImageOptimizer::thumbnail($path, $width);
            if ($thumb) {
                $path = $thumb;
            }
        }

        $fullPath = Storage::disk('public')->path($path);
        $mime = Storage::disk('public')->mimeType($path);

        if (! in_array($mime, self::INLINE_MIME_TYPES, true)) {
            return response()->download($fullPath, basename($path), [
                'Content-Type'           => 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        // every stored file has a unique name and never changes, so the browser may keep it for a year:
        // each photo is downloaded once per device, then opens instantly (private: only for signed-in users)
        $response = response()->file($fullPath, [
            'Content-Type'           => $mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setPrivate();
        $response->setMaxAge(31536000);
        $response->setImmutable();

        return $response;
    }
}
