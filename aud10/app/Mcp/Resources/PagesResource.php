<?php

namespace App\Mcp\Resources;

use App\Models\Document;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;

/**
 * A resource is data the AI app can READ. It has an address, not arguments.
 */
#[Name('pages')]
#[Uri('docs://pages')]
#[MimeType('application/json')]
#[Description('The documentation pages that can be searched.')]
class PagesResource extends Resource
{
    public function handle(): Response
    {
        return Response::json(
            Document::withCount('chunks')->orderBy('title')->get(['id', 'title', 'url'])
                ->map->only(['title', 'url', 'chunks_count'])
        );
    }
}
