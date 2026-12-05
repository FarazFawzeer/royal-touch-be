<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

trait HandlesUploads
{
    /** Save an uploaded file under public/uploads/{folder} and return its relative path. */
    protected function storeUpload(UploadedFile $file, string $folder): string
    {
        $dir = public_path('uploads/'.$folder);
        File::ensureDirectoryExists($dir);
        $name = now()->format('YmdHis').'_'.Str::random(8).'.'.strtolower($file->getClientOriginalExtension());
        $file->move($dir, $name);

        return 'uploads/'.$folder.'/'.$name;
    }

    protected function deleteUpload(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/') && File::exists(public_path($path))) {
            File::delete(public_path($path));
        }
    }
}
