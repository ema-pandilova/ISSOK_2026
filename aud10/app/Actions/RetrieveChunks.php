<?php

namespace App\Actions;

use App\Models\Chunk;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Reranking;

/**
 * Retrieval: find the chunks that answer a question.
 *
 *   dense    meaning: the nearest vectors (cosine similarity, pgvector)
 *   keyword  words: Postgres full-text search on the rare words (the idea of BM25)
 *   hybrid   both lists merged with Reciprocal Rank Fusion
 */
final class RetrieveChunks
{
    private const COLUMNS = ['id', 'document_id', 'position', 'heading', 'anchor', 'content', 'tokens'];

    public function handle(string $question, string $mode = 'dense', ?int $k = null): Collection
    {
        $vector = $mode === 'keyword' ? [] : $this->embed($question);

        return $this->search($question, $vector, $mode, $k);
    }

    /**
     * The question as a vector, made by the same model as the chunks.
     *
     * @return list<float>
     */
    public function embed(string $question): array
    {
        return Embeddings::for([$question])->generate()->embeddings[0];
    }

    /**
     * @param  list<float>  $vector
     */
    public function search(string $question, array $vector, string $mode = 'dense', ?int $k = null): Collection
    {
        $k ??= config('rag.top_k');

        $chunks = match ($mode) {
            'dense' => $this->dense($vector, $k),
            'keyword' => $this->keyword($question, $k),
            'hybrid' => $this->hybrid($question, $vector, $k),
            default => throw new InvalidArgumentException("Unknown search mode [{$mode}]."),
        };

        return $chunks->load('document');
    }

    private function dense(array $vector, int $k): Collection
    {
        return Chunk::query()
            ->select(self::COLUMNS)
            ->selectVectorDistance('embedding', $vector, as: 'distance')
            ->whereVectorSimilarTo('embedding', $vector, minSimilarity: config('rag.min_similarity'))
            ->limit($k)
            ->get()
            ->each(fn (Chunk $chunk) => $chunk->setAttribute('score', round(1 - $chunk->distance, 3)));
    }

    private function keyword(string $question, int $k): Collection
    {
        $words = $this->rareWords($question);

        if ($words === []) {
            return new Collection;
        }

        $query = implode(' | ', array_map(fn ($word) => "'".str_replace("'", "''", $word)."'", $words));   // 'embed' | 'migrat'

        return Chunk::query()
            ->select(self::COLUMNS)
            ->selectRaw("ts_rank_cd(to_tsvector('english', content), ?::tsquery, 1) as score", [$query])
            ->whereRaw("to_tsvector('english', content) @@ ?::tsquery", [$query])
            ->orderByDesc('score')
            ->limit($k)
            ->get()
            ->each(fn (Chunk $chunk) => $chunk->setAttribute('score', round($chunk->score, 3)));
    }

    /**
     * The question's words as Postgres stems them ("embeddings" → "embed"),
     * without the common ones: a word that is in more than 5% of all chunks
     * ("laravel", "store") does not help to pick the right chunk. Rare words do.
     *
     * @return list<string>
     */
    private function rareWords(string $question): array
    {
        $words = collect(DB::select(<<<'SQL'
            select word, (select count(*) from chunks where to_tsvector('english', content) @@ quote_literal(word)::tsquery) as chunks
            from unnest(tsvector_to_array(to_tsvector('english', ?))) as word
            SQL, [$question]))->where('chunks', '>', 0);

        $rare = $words->where('chunks', '<=', 0.05 * Chunk::count());

        return ($rare->isNotEmpty() ? $rare : $words)->pluck('word')->all();
    }

    private function hybrid(string $question, array $vector, int $k): Collection
    {
        $dense = $this->dense($vector, 20)->keyBy('id');
        $keyword = $this->keyword($question, 20)->keyBy('id');

        $denseRanks = $dense->keys()->flip()->map(fn ($i) => $i + 1);      // id => 1, 2, 3...
        $keywordRanks = $keyword->keys()->flip()->map(fn ($i) => $i + 1);

        $chunks = new Collection;

        foreach (self::fuse($dense->keys()->all(), $keyword->keys()->all()) as $id => $score) {
            $chunk = $dense->get($id) ?? $keyword->get($id);
            $chunk->setAttribute('score', round($score, 4));
            $chunk->setAttribute('ranks', array_filter([
                'dense' => $denseRanks[$id] ?? null,
                'keyword' => $keywordRanks[$id] ?? null,
            ]));
            $chunks->push($chunk);
        }

        return config('rag.rerank_provider')
            ? $this->rerank($question, $chunks, $k)
            : $chunks->take($k)->values();
    }

    /**
     * Reciprocal Rank Fusion: score = sum of 1 / (60 + rank) over the lists.
     *
     * @param  list<int>  ...$rankings  chunk ids, best first
     * @return array<int, float> id => score, best first
     */
    public static function fuse(array ...$rankings): array
    {
        $scores = [];

        foreach ($rankings as $ranking) {
            foreach (array_values($ranking) as $index => $id) {
                $scores[$id] = ($scores[$id] ?? 0) + 1 / (60 + $index + 1);
            }
        }

        arsort($scores);

        return $scores;
    }

    /**
     * Optional: a reranker reads the question and each candidate together
     * and orders them again (needs RAG_RERANK_PROVIDER, e.g. cohere or jina).
     */
    private function rerank(string $question, Collection $candidates, int $k): Collection
    {
        $response = Reranking::of($candidates->pluck('content')->all())
            ->limit($k)
            ->rerank($question, provider: config('rag.rerank_provider'));

        return new Collection(array_map(function ($result) use ($candidates) {
            $chunk = $candidates[$result->index];
            $chunk->setAttribute('score', round($result->score, 3));

            return $chunk;
        }, $response->results));
    }
}
