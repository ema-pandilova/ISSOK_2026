<?php

namespace App\Console\Commands;

use App\Actions\IngestDocument;
use App\Models\Chunk;
use App\Models\Document;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('docs:ingest {path? : A file or a folder (default: storage/app/docs)}')]
#[Description('Load, chunk, embed and store documents')]
class IngestDocs extends Command
{
    public function handle(IngestDocument $ingest): int
    {
        $path = $this->argument('path') ?? storage_path('app/docs');

        $files = is_dir($path)
            ? collect(glob("{$path}/*.{md,txt,pdf}", GLOB_BRACE))
            : collect([$path]);

        $started = microtime(true);

        $this->withProgressBar($files, function (string $file) use ($ingest) {
            $name = pathinfo($file, PATHINFO_FILENAME);

            $ingest->handle($file, url: str_contains($file, 'app/docs')
                ? "https://laravel.com/docs/13.x/{$name}"
                : null);
        });

        $this->newLine(2);
        $this->info(sprintf(
            '%d documents, %d chunks in %.1f s',
            Document::count(), Chunk::count(), microtime(true) - $started,
        ));

        return self::SUCCESS;
    }
}
