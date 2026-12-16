<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

/**
 * A prompt is a ready-made question the USER can pick in the AI app.
 */
#[Name('explain_topic')]
#[Description('Explain a Laravel topic to a student, from the documentation.')]
class ExplainTopicPrompt extends Prompt
{
    public function handle(Request $request): Response
    {
        $request->validate(['topic' => 'required|string|max:100']);

        return Response::text(
            "Explain {$request->get('topic')} in Laravel 13 to a student who knows PHP but is new to Laravel. "
            .'Call search_docs first, use only what it returns, and end with one short code example.'
        );
    }

    public function arguments(): array
    {
        return [
            new Argument('topic', 'The topic, for example: queues', required: true),
        ];
    }
}
