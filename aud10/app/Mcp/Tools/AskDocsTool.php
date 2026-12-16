<?php

namespace App\Mcp\Tools;

use App\Actions\AnswerQuestion;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('ask_docs')]
#[Description('Ask a question about Laravel 13. Answers from the docs, with numbered sources.')]
class AskDocsTool extends Tool
{
    public function handle(Request $request, AnswerQuestion $answerQuestion): Response
    {
        $request->validate(['question' => 'required|string|max:500']);

        $answer = $answerQuestion->handle($request->get('question'), mode: 'dense');

        $sources = $answer->sources->values()
            ->map(fn ($chunk, $i) => '['.($i + 1).'] '.$chunk->label().' '.$chunk->link())
            ->implode("\n");

        return Response::text($answer->text."\n\nSources:\n".$sources);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'question' => $schema->string()->description('The question, in any language.')->required(),
        ];
    }
}
