<?php

namespace App\Mcp\Tools;

use App\Actions\RetrieveChunks;
use App\Models\Chunk;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('search_docs')]
#[Description('Search the Laravel 13 docs. Returns the most relevant sections with their links.')]
class SearchDocsTool extends Tool
{
    /**
     * The same Action as the web page and `php artisan docs:ask`.
     */
    public function handle(Request $request, RetrieveChunks $retrieve): Response
    {
        $request->validate(['query' => 'required|string|max:500']);

        $chunks = $retrieve->handle($request->get('query'), mode: 'dense');

        return Response::text($chunks->map(fn (Chunk $chunk) => "## {$chunk->label()}\n{$chunk->link()}\n\n{$chunk->content}")
            ->implode("\n\n---\n\n") ?: 'Nothing found.');
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('What to search for, in any language.')->required(),
        ];
    }
}
