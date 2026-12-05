<?php

namespace App\Console\Commands;

use App\Services\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/** Create WebP copies for pictures that were uploaded before WebP copies existed. */
class MakeWebpImages extends Command
{
    protected $signature = 'images:webp {--force : Remake WebP copies that already exist}';

    protected $description = 'Make a fast WebP copy (same name) of every uploaded JPG/PNG/GIF in public/uploads';

    public function handle(ImageOptimizer $optimizer): int
    {
        if (! ImageOptimizer::supported()) {
            $this->error('This server\'s PHP GD extension has no WebP support, so copies cannot be made.');

            return self::FAILURE;
        }
        $root = public_path('uploads');
        if (! is_dir($root)) {
            $this->info('No uploads yet.');

            return self::SUCCESS;
        }

        $files = collect(File::allFiles($root))
            ->filter(fn ($f) => in_array(strtolower($f->getExtension()), ['jpg', 'jpeg', 'png', 'gif', 'bmp'], true));

        $made = $skipped = $saved = 0;
        $bar = $this->output->createProgressBar($files->count());
        foreach ($files as $file) {
            $path = $file->getPathname();
            $existed = is_file(ImageOptimizer::webpPath($path));
            if ($existed && ! $this->option('force')) {
                $skipped++;
            } elseif ($webp = $optimizer->makeWebp($path, true)) {
                $made++;
                $saved += max(0, $file->getSize() - filesize($webp));
            } else {
                $skipped++;
            }
            $bar->advance();
        }
        $bar->finish();
        $this->newLine(2);
        $this->info("WebP copies made: {$made}. Skipped: {$skipped}. Space saved when showing images: ".round($saved / 1048576, 1).' MB.');

        return self::SUCCESS;
    }
}
