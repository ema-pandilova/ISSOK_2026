# aud10: RAG in Laravel 13

This is the demo from auditory exercise 10. You ask a question about Laravel 13. The app finds the parts of the Laravel documentation that match it, and a local AI model answers from them and shows the sources.

It uses:

- Laravel 13 with the AI SDK (`laravel/ai`) and `laravel/mcp`
- PostgreSQL with pgvector, in Docker
- Ollama with two local models: `qwen3.5:9b` writes the answers and `bge-m3` turns text into vectors

The documentation it searches is in `storage/app/docs` (24 pages of the Laravel 13 docs, MIT license).

## Run it

You need PHP 8.3, Composer, Docker and [Ollama](https://ollama.com).

```bash
composer install
cp .env.example .env
php artisan key:generate
ollama pull qwen3.5:9b
ollama pull bge-m3
docker compose up -d
php artisan migrate
php artisan docs:ingest
php artisan serve
```

Then open http://127.0.0.1:8000 and ask a question.

`docs:ingest` reads the docs, cuts them into chunks and saves a vector for every chunk. It takes a minute or two. The first answer is slow because the models are still loading. If your laptop is too slow, put a smaller model in `OLLAMA_CHAT_MODEL` in `.env`.

## Try it in the terminal

```bash
php artisan docs:ask "How do I add a vector column?"
php artisan docs:ask "How do I add a vector column?" --mode=off
php artisan docs:agent "How do I add a vector column?"
php artisan test
```

The first command answers with RAG. The second asks the model alone, without the docs. Compare the two answers: without the docs the model does not know the new `vector()` column. The third one is an agent that decides by itself when to search.

## Where to look in the code

- `app/Actions/AnswerQuestion.php` is the whole RAG flow: search, build the prompt, ask the model.
- `app/Actions/RetrieveChunks.php` searches with `whereVectorSimilarTo()`.
- `app/Actions/BuildPrompt.php` puts the chunks it found into the prompt.
- `app/Ai/Agents/DocsAssistant.php` has the instructions for the model.
- `database/migrations/*_create_chunks_table.php` has the `vector()` column.
- `app/Actions/IngestDocument.php` and `app/Actions/ChunkText.php` cut the docs into chunks and save them.
- `app/Ai/Agents/DocsAgent.php` is the agent with a search tool.
- `routes/ai.php` and `app/Mcp` are the MCP server, so apps like Claude or Cursor can use this app. Run `php artisan mcp:inspector docs` to click through its tools.

The logic is in Actions: small classes with one `handle()` method. The web page, the Artisan commands and the MCP server all call the same Actions.
