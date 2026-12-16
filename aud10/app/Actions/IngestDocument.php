<?php

namespace App\Actions;

use App\Models\Document;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Embeddings;

/**
 * Ingestion: load → chunk → embed → store.
 * Ingesting the same file again replaces the old version.
 */
final class IngestDocument
{
    public function __construct(
        private LoadDocument $load,
        private ChunkText $chunk,
    ) {}

    public function handle(string $path, ?string $url = null, ?string $name = null): Document
    {
        $source = $name ?? basename($path);

        ['title' => $title, 'text' => $text] = $this->load->handle($path, $source);

        $chunks = $this->chunk->handle($text);

        $embeddings = $this->embed($title, $chunks);

        return DB::transaction(function () use ($source, $title, $url, $chunks, $embeddings) {
            Document::where('source', $source)->delete();   // chunks go with it (cascade)

            $document = Document::create(['title' => $title, 'source' => $source, 'url' => $url]);

            foreach ($chunks as $i => $chunk) {
                $document->chunks()->create([...$chunk, 'position' => $i, 'embedding' => $embeddings[$i]]);
            }

            return $document;
        });
    }

    /**
     * One vector per chunk. The title and heading go in front of the text,
     * so "Validation › Form Requests" is part of what the chunk means.
     *
     * @return list<list<float>>
     */
    private function embed(string $title, array $chunks): array
    {
        $texts = array_map(
            fn ($chunk) => ($chunk['heading'] ? "{$title} › {$chunk['heading']}" : $title)."\n\n".$chunk['content'],
            $chunks,
        );

        $embeddings = [];

        foreach (array_chunk($texts, 32) as $batch) {
            array_push($embeddings, ...Embeddings::for($batch)->timeout(120)->generate()->embeddings);
        }

        return $embeddings;
    }
}
