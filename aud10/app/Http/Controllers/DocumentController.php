<?php

namespace App\Http\Controllers;

use App\Actions\IngestDocument;
use App\Models\Document;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DocumentController extends Controller
{
    public function index(): View
    {
        return view('documents.index', [
            'documents' => Document::withCount('chunks')->orderBy('title')->get(),
        ]);
    }

    /**
     * Upload a file: the same Action as `php artisan docs:ingest`.
     */
    public function store(Request $request, IngestDocument $ingest): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:md,txt,pdf', 'max:5120'],
        ]);

        $file = $request->file('file');
        $document = $ingest->handle($file->getRealPath(), name: $file->getClientOriginalName());

        return redirect()->route('documents.show', $document)
            ->with('status', "{$file->getClientOriginalName()}: {$document->chunks()->count()} chunks stored.");
    }

    public function show(Document $document): View
    {
        $chunks = $document->chunks()->get();

        return view('documents.show', [
            'document' => $document,
            'chunks' => $chunks,
            'overlaps' => $chunks->map(fn ($chunk, $i) => $i > 0 && $chunks[$i - 1]->heading === $chunk->heading
                ? $this->overlap($chunks[$i - 1]->content, $chunk->content)
                : ''),
        ]);
    }

    /**
     * The start of $next that repeats the end of $previous.
     */
    private function overlap(string $previous, string $next): string
    {
        $best = '';
        $offset = 0;

        while (($pos = strpos($next, "\n\n", $offset)) !== false) {
            $prefix = substr($next, 0, $pos);

            if (str_ends_with($previous, $prefix)) {
                $best = $prefix;
            }

            $offset = $pos + 2;
        }

        return $best;
    }
}
