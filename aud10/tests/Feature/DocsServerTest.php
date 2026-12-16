<?php

namespace Tests\Feature;

use App\Mcp\Prompts\ExplainTopicPrompt;
use App\Mcp\Resources\PagesResource;
use App\Mcp\Servers\DocsServer;
use App\Mcp\Tools\SearchDocsTool;
use Tests\TestCase;

/**
 * Uses the real Postgres database and Ollama (the ingested docs), like the demo.
 * Never add RefreshDatabase here: it would delete the ingested documents.
 */
class DocsServerTest extends TestCase
{
    public function test_search_docs_tool_returns_the_vector_query_section(): void
    {
        $response = DocsServer::tool(SearchDocsTool::class, ['query' => 'How do I search records by vector similarity?']);

        $response->assertOk()->assertSee('whereVectorSimilarTo');
    }

    public function test_search_docs_tool_needs_a_query(): void
    {
        DocsServer::tool(SearchDocsTool::class, [])->assertHasErrors();
    }

    public function test_the_pages_resource_lists_the_documents(): void
    {
        DocsServer::resource(PagesResource::class)->assertOk()->assertSee('Validation');
    }

    public function test_the_explain_prompt_puts_the_topic_in_the_question(): void
    {
        DocsServer::prompt(ExplainTopicPrompt::class, ['topic' => 'queues'])->assertOk()->assertSee('Explain queues in Laravel 13');
    }
}
