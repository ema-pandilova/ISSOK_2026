<?php

namespace App\Actions;

use App\Models\Chunk;
use Illuminate\Support\Collection;

/**
 * Augmentation: put the retrieved chunks into the prompt, numbered,
 * so the model can cite them as [1], [2]...
 */
final class BuildPrompt
{
    public function handle(string $question, Collection $chunks): string
    {
        if ($chunks->isEmpty()) {
            return "Sources: none were found.\n\nQuestion: {$question}";
        }

        $sources = $chunks->values()
            ->map(fn (Chunk $chunk, int $i) => '['.($i + 1).'] '.$chunk->label()."\n".$chunk->content)
            ->implode("\n\n");

        return "Sources:\n\n{$sources}\n\nQuestion: {$question}\n\n"
            .'Answer only from the sources above and cite them like [1]. At most 120 words.';
    }
}
