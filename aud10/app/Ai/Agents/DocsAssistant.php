<?php

namespace App\Ai\Agents;

use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * Generation: the model answers from the sources BuildPrompt gives it.
 * A low temperature: we want the facts from the sources, not creativity.
 */
#[Temperature(0.2)]
class DocsAssistant implements Agent, HasProviderOptions
{
    use Promptable;

    public function instructions(): Stringable|string
    {
        return <<<'TEXT'
            You answer questions about Laravel using ONLY the numbered sources in the message.
            Cite every fact with its source number in square brackets, like [1] or [2][3].
            If the sources do not contain the answer, say that you could not find it in the documents. Do not guess.
            Answer in the same language as the question, in at most 120 words, with at most one short code example.
            TEXT;
    }

    /**
     * Ollama only: a context window big enough for 5 sources, no "thinking" text,
     * and the model stays in memory for an hour (Ollama's default is 5 minutes).
     */
    public function providerOptions(Lab|string $provider): array
    {
        return $provider === Lab::Ollama ? ['num_ctx' => 8192, 'think' => false, 'keep_alive' => '1h'] : [];
    }
}
