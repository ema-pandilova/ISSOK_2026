<?php

namespace App\Ai\Agents;

use App\Mcp\Tools\SearchDocsTool;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * Agentic RAG: here the MODEL decides when to search and what to search for.
 * (DocsAssistant is the classic way: our code searches first, always.)
 */
#[Temperature(0.2)]
#[MaxSteps(4)]
class DocsAgent implements Agent, HasProviderOptions, HasTools
{
    use Promptable;

    public function instructions(): Stringable|string
    {
        return <<<'TEXT'
            You help students with Laravel 13. Your own knowledge of Laravel is old and often wrong.
            For every question about Laravel, PHP, databases or code you MUST call search_docs first,
            with a short query in English, and answer only from what it returns.
            Only if the question has nothing to do with programming, answer without searching.
            Answer in the same language as the question, in at most 120 words, with at most one short code example.
            TEXT;
    }

    /**
     * The same tool class that the MCP server offers to Claude or Cursor.
     * Laravel has a ready-made one too: SimilaritySearch::usingModel(Chunk::class, 'embedding').
     */
    public function tools(): iterable
    {
        return [new SearchDocsTool];
    }

    public function providerOptions(Lab|string $provider): array
    {
        return $provider === Lab::Ollama ? ['num_ctx' => 8192, 'think' => false, 'keep_alive' => '1h'] : [];
    }
}
