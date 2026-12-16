<?php

namespace Tests\Feature;

use App\Actions\AnswerQuestion;
use App\Ai\Agents\DocsAssistant;
use Laravel\Ai\Prompts\AgentPrompt;
use Tests\TestCase;

/**
 * The model is faked: no call to Ollama's chat model, the same result every time.
 * The search is real (Postgres), so this checks what we put in the prompt.
 */
class AnswerQuestionTest extends TestCase
{
    public function test_the_model_gets_the_numbered_sources_and_the_question(): void
    {
        DocsAssistant::fake(['Use whereVectorSimilarTo() [1].']);

        $answer = app(AnswerQuestion::class)->handle('whereVectorSimilarTo minSimilarity', mode: 'keyword');

        $this->assertSame('Use whereVectorSimilarTo() [1].', $answer->text);

        DocsAssistant::assertPrompted(fn (AgentPrompt $prompt) => $prompt->contains('Sources:')
            && $prompt->contains('[1] ')
            && $prompt->contains('Question: whereVectorSimilarTo minSimilarity'));
    }

    public function test_without_sources_the_model_is_told_so(): void
    {
        DocsAssistant::fake(['I could not find it in the documents.']);

        app(AnswerQuestion::class)->handle('Како да ја валидирам формата?', mode: 'keyword');

        DocsAssistant::assertPrompted(fn (AgentPrompt $prompt) => $prompt->contains('Sources: none were found.'));
    }
}
