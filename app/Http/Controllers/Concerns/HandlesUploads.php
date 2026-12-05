<?php

namespace App\Http\Controllers\Concerns;

use App\Services\ImageOptimizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait HandlesUploads
{
    /** File types we ever keep. SVG is left out on purpose: it can carry script. */
    private static array $safeExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];

    /** Validation rule for picture uploads (no SVG). */
    protected function imageRule(int $maxKb = 2048): string
    {
        return 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:'.$maxKb;
    }

    /**
     * Save an uploaded file under public/uploads/{folder} and return its relative path.
     * The file name and extension are chosen here from the file's real content, never
     * from the name the uploader gave it, so a disguised script can't be saved as .php.
     */
    protected function storeUpload(UploadedFile $file, string $folder): string
    {
        $ext = strtolower((string) $file->guessExtension());
        if ($ext === 'jpe') {
            $ext = 'jpg';
        }
        if (! in_array($ext, self::$safeExtensions, true)) {
            throw ValidationException::withMessages(['file' => 'This file type is not allowed. Please upload a JPG, PNG, WebP or PDF.']);
        }

        $folder = preg_replace('/[^a-z0-9_-]/i', '', $folder);
        $dir = public_path('uploads/'.$folder);
        File::ensureDirectoryExists($dir);
        $name = now()->format('YmdHis').'_'.Str::random(12).'.'.$ext;
        $file->move($dir, $name);

        // Pictures also get a light WebP copy with the same name, used wherever the image is shown.
        if ($ext !== 'pdf' && $ext !== 'webp') {
            app(ImageOptimizer::class)->makeWebp($dir.DIRECTORY_SEPARATOR.$name);
        }

        return 'uploads/'.$folder.'/'.$name;
    }

    protected function deleteUpload(?string $path): void
    {
        if (! $path || ! str_starts_with($path, 'uploads/') || str_contains($path, '..')) {
            return;
        }
        foreach (array_unique([$path, ImageOptimizer::webpPath($path)]) as $p) {
            if (File::exists(public_path($p))) {
                File::delete(public_path($p));
            }
        }
    }
}
