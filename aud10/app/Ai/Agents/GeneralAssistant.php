<?php

namespace App\Ai\Agents;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * The same model WITHOUT RAG: it can only use what it learned in training.
 */
class GeneralAssistant implements Agent, HasProviderOptions
{
    use Promptable;

    public function instructions(): Stringable|string
    {
        return 'You are a helpful assistant for Laravel developers. Answer in the same language as the question, in at most 120 words, with at most one short code example.';
    }

    public function providerOptions(Lab|string $provider): array
    {
        return $provider === Lab::Ollama ? ['think' => false, 'keep_alive' => '1h'] : [];
    }
}
