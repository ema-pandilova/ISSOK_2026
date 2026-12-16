<?php

namespace App\Mcp\Servers;

use App\Mcp\Prompts\ExplainTopicPrompt;
use App\Mcp\Resources\PagesResource;
use App\Mcp\Tools\AskDocsTool;
use App\Mcp\Tools\SearchDocsTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

/**
 * Our RAG app as an MCP server: Claude, ChatGPT or Cursor can use it as a tool.
 */
#[Name('Laravel Docs')]
#[Version('1.0.0')]
#[Instructions('Search the Laravel 13 documentation stored in this app, or ask it a question and get an answer with sources.')]
class DocsServer extends Server
{
    /** What the AI app can DO. The model decides when. */
    protected array $tools = [
        SearchDocsTool::class,
        AskDocsTool::class,
    ];

    /** What the AI app can READ. */
    protected array $resources = [
        PagesResource::class,
    ];

    /** Ready-made questions the user can pick. */
    protected array $prompts = [
        ExplainTopicPrompt::class,
    ];
}
