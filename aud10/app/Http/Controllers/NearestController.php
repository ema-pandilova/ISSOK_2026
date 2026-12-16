<?php

namespace App\Http\Controllers;

use App\Actions\RetrieveChunks;
use App\Models\Chunk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The same search as JSON. The animated presentation calls it
 * and shows the five nearest chunks on its map.
 */
class NearestController extends Controller
{
    public function __invoke(Request $request, RetrieveChunks $retrieve): JsonResponse
    {
        $question = mb_substr(trim((string) $request->query('q')), 0, 500);

        if ($question === '') {
            return response()->json(['ms' => 0, 'results' => []]);
        }

        $start = hrtime(true);
        $chunks = $retrieve->handle($question);

        return response()->json([
            'ms' => (int) round((hrtime(true) - $start) / 1e6),
            'results' => $chunks->map(fn (Chunk $chunk) => [
                'source' => $chunk->document->source,
                'position' => $chunk->position,
                'title' => $chunk->document->title,
                'heading' => $chunk->heading,
                'score' => $chunk->score,
            ])->values(),
        ]);
    }
}
