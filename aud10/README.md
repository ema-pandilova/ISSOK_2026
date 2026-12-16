# aud10 demo: Ask the Laravel docs (RAG in Laravel 13)

A small RAG app: 24 pages of the Laravel 13 documentation are cut into chunks, turned into vectors and stored in PostgreSQL (pgvector). A question is turned into a vector, the closest chunks are found, put into the prompt, and a local model answers with numbered sources. Everything runs on this laptop through Ollama: no API key, no cost.

Shown after the animated presentation `week9/aud10-rag-presentation.html` (the same content as plain slides, with Macedonian notes, for Moodle: `week9/ISOK aud10 2026.pptx`). Students do not run it. The presenter's guide, in Macedonian, with what to do, what to say and which code to open at every step: `week9/aud10-demo-guide.html`.

| | |
|---|---|
| Laravel | 13.46, PHP 8.3, `laravel/ai` 1.6 (AI SDK), `laravel/mcp` 1.4 |
| Database | PostgreSQL 17 + pgvector in Docker (`docker-compose.yml`, port 5433) |
| Chat model | `qwen3.5:9b` through Ollama (about 5 to 14 s per answer) |
| Embedding model | `bge-m3` through Ollama (1024 numbers per text, multilingual: Macedonian questions find English docs) |
| Knowledge base | `storage/app/docs/*.md`: 24 Laravel 13 docs pages (MIT, see `storage/app/docs/LICENSE`), 1,526 chunks |

## Before class (5 minutes)

```bash
colima start                       # Docker (if it is not running)
open -a Ollama                     # Ollama in the menu bar
cd week9/aud10-demo
docker compose up -d               # Postgres + pgvector, the data is already in it
php artisan serve                  # http://127.0.0.1:8000, keep it running
```

If Ollama opens a "Create an account" window, click "No thanks, I'll use Ollama locally" and close it: no account is needed. If `php artisan serve` says the address is already in use, the demo is already running.

Then warm up the model: `php artisan docs:ask "How do I add a vector column?"` prints 5 sources and an answer. The first answer loads the models into memory (20 to 30 s); after that answers take 5 to 14 s. The chat model then stays in memory for an hour after every answer (`keep_alive` in the agents), so do this within the hour before the demo.

`php artisan serve` must run on port 8000 during the presentation too: the live question in scene 11 asks `GET /api/nearest?q=...`.

## First-time setup (already done on this laptop)

```bash
composer install
cp .env.example .env && php artisan key:generate
ollama pull qwen3.5:9b && ollama pull bge-m3
docker compose up -d
php artisan migrate
php artisan docs:ingest            # 24 files → 1,526 chunks in about a minute
```

## Demo order (after the presentation, about 20 minutes)

1. **RAG off vs on.** Click the first example ("How do I store embeddings in a Laravel migration and search them?").
   - Mode *RAG off*: the model alone. The answer changes every run, but it is always the old way: a `text`, `json` or `double` column, raw SQL or "compute the similarity in PHP", sometimes a class or method that does not exist. Never the `vector()` column or `whereVectorSimilarTo()`: it was trained before Laravel 13.
   - Mode *Dense*: the real Laravel 13 answer (`vector` column, `AsVector`, `whereVectorSimilarTo`) with numbered sources (for example [1] [3]). Click a [n]: it jumps to the source; click the source: the exact section on laravel.com.
2. **What the model saw.** Scroll down: the time bar (search is milliseconds, the model is seconds), then "Show the prompt": the instructions, the 5 numbered chunks, the question. This is augmentation.
3. **Macedonian question** (second example), mode *Dense*: it finds the English sections and answers in Macedonian (slower, about 13 s: Cyrillic text is more tokens). Then mode *Keyword*: no sources at all, keyword search does not understand Macedonian, and the model says it cannot answer.
4. **New knowledge, no retraining.** The fourth example ("send an email in the background") first: the mail page is not in the knowledge base, so the sources are about queues and Artisan (close scores, 0.54 to 0.60) and the answer never has `Mail::to()->queue()`. Then Documents → choose `storage/app/extra/mail.md` → "Load, chunk, embed, store" (about 3 s, 64 chunks; green text in the chunk viewer is the overlap). Ask again: now `Mail::to(...)->queue(...)` with sources.
5. **The code**, one question through five files: `AnswerQuestion`, `RetrieveChunks::dense()`, `BuildPrompt`, `DocsAssistant`, the chunks migration (see the tour below).
6. **The agent decides.** `php artisan docs:agent "Како да додадам vector колона во миграција?"`: the model asks for `search_docs` with an English query it wrote itself, Laravel runs the tool, the model answers. `php artisan docs:agent "Колку е 17 по 23?"`: no tool call.
7. **MCP.** The two messages from the presentation, with plain curl (no internet needed):

   ```bash
   curl -s http://127.0.0.1:8000/mcp/docs -H 'Content-Type: application/json' \
     -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}' | jq '.result.tools[] | {name, description}'
   curl -s http://127.0.0.1:8000/mcp/docs -H 'Content-Type: application/json' \
     -d '{"jsonrpc":"2.0","id":2,"method":"tools/call","params":{"name":"search_docs","arguments":{"query":"How do I add a vector column?"}}}' \
     | jq -r '.result.content[0].text' | head -20
   ```

If there is time: run `claude` in this folder (it finds the `laravel-docs` server in `.mcp.json`; approve it once) and ask it to use laravel-docs; or `php artisan mcp:inspector docs` (the first run downloads the inspector with npx, so it needs the internet); or the third example in mode *Hybrid* (dense #1, keyword #1, merged with RRF); or `php artisan test`.

To reset after class: `php artisan tinker --execute="App\Models\Document::where('source', 'mail.md')->delete()"`.

## Tour of the code (the files worth opening, in this order)

The query side, following one request:

1. `routes/web.php`: the page, the documents, and `/api/nearest` for the presentation.
2. `app/Http/Controllers/AskController.php`: `store()` validates (`AskRequest`) and hands the question to the Action. No RAG code in the controller.
3. `app/Actions/AnswerQuestion.php`: the whole query side in one screen: embed the question, search, build the prompt, generate, with a timer around each step. Mode `off` asks the model without sources.
4. `app/Actions/RetrieveChunks.php`:
   - `dense()`: `selectVectorDistance` + `whereVectorSimilarTo` (pgvector, cosine);
   - `keyword()` + `rareWords()`: Postgres full-text search on the rare words only (the BM25 idea);
   - `hybrid()` + `fuse()`: Reciprocal Rank Fusion, `1 / (60 + rank)`.
5. `app/Actions/BuildPrompt.php`: augmentation, the numbered sources.
6. `app/Ai/Agents/DocsAssistant.php`: the instructions (answer only from the sources, cite [n], say when you do not know) and the Ollama options. `GeneralAssistant` is the same without RAG.

The ingestion side:

7. `database/migrations/*_create_chunks_table.php`: `ensureVectorExtensionExists()`, `vector('embedding', dimensions: 1024)->index()` (HNSW), `fullText('content')`.
8. `app/Models/Chunk.php`: the `AsVector` cast, `label()` and `link()` for citations.
9. `app/Actions/IngestDocument.php`: load → chunk → `Embeddings::for($texts)->generate()` → store, in a transaction; the same file again replaces the old version.
10. `app/Actions/ChunkText.php`: a new chunk at every heading, paragraphs packed up to 512 tokens, 64 tokens of overlap, code blocks never cut on blank lines.
11. `config/ai.php` (the `ollama` provider with the two models) and `config/rag.php` (chunk size, overlap, k, threshold).

Agentic RAG and MCP:

12. `app/Ai/Agents/DocsAgent.php`: an agent with a tool. The model decides when to search and what to search for (`#[MaxSteps(4)]`). Its tool is `SearchDocsTool`, the same class the MCP server offers.
13. `app/Console/Commands/AskAgent.php`: `php artisan docs:agent "..."`. It uses `stream()` and prints the tool call, the sections the tool returned, then the answer.
14. `routes/ai.php`: `Mcp::local('docs', ...)` for apps on this computer, `Mcp::web('/mcp/docs', ...)` over HTTP.
15. `app/Mcp/Servers/DocsServer.php`: the tools (`search_docs`, `ask_docs`), the resource (`docs://pages`, `app/Mcp/Resources/PagesResource.php`) and the prompt (`explain_topic`, `app/Mcp/Prompts/ExplainTopicPrompt.php`).
16. `app/Mcp/Tools/SearchDocsTool.php`: name, description, `schema()` and `handle()`, which asks for `RetrieveChunks`.

One Action, many entry points:

17. `app/Console/Commands/AskDocs.php`: the same `AnswerQuestion` from the terminal (`php artisan docs:ask "..." --mode=hybrid`).
18. `app/Http/Controllers/NearestController.php`: the same `RetrieveChunks` as JSON, for the live question in the presentation.
19. `tests/`: `ChunkTextTest` (6), `ReciprocalRankFusionTest` (2), `DocsServerTest` (4: tool, missing argument, resource, prompt), `AnswerQuestionTest` (2, with `DocsAssistant::fake()`, so no chat model is called). `php artisan test`: 14 tests.

## Things students ask

- **Why not SQLite?** Vector queries need PostgreSQL with pgvector or MariaDB 11.7+. On SQLite `whereVectorSimilarTo()` throws "Vector distance queries are only supported by Postgres and MariaDB" (that is why `phpunit.xml` here does not switch to SQLite).
- **Why is dense the default and not hybrid?** On these docs, with full questions, dense was best. Keyword search helps when the question has exact names (`whereVectorSimilarTo`, `queue:work`); for long questions its word matches pull in noise. Measure on your own questions before choosing.
- **Where are the 1024 numbers?** In `chunks.embedding` (`select embedding from chunks limit 1` in any Postgres client, port 5433, user `aud10`, password `secret`). The model hides them in JSON (`$hidden`).
- **Why do the chunks start with "Title › Heading" when they are embedded?** `IngestDocument::embed()` puts the title and heading in front of the text, so a short chunk still "knows" what it is about.
- **Can it use OpenAI or Claude instead?** Yes, change `AI_PROVIDER` in `.env` and add the key. The embeddings must then be made again by the same embedding model (`php artisan migrate:fresh && php artisan docs:ingest`), and `EMBEDDING_DIMENSIONS` must match it. Anthropic has no embeddings, so embeddings would stay on Ollama.
- **Does the agent always search?** Not necessarily: the model decides. With softer instructions it answered the vector column question from memory, wrongly; the current instructions in `DocsAgent` made it search in 50 of 50 runs. Instructions are a request, not a guarantee; classic RAG (`docs:ask`) always searches.
- **Why do answers take seconds?** Retrieval is about 100 ms; the model writes about 20 tokens per second on this laptop. The time bar on the page shows it.
- **Reranking?** `RetrieveChunks::rerank()` is there but off: it needs a reranking provider (Cohere, Jina, VoyageAI). Set `RAG_RERANK_PROVIDER` and its key to try it.
