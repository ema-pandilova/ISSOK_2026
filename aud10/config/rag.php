<?php

return [

    // Which provider and model answer the questions and make the embeddings.
    'chat_provider' => env('AI_PROVIDER', 'ollama'),
    'chat_model' => env('OLLAMA_CHAT_MODEL', 'qwen3.5:9b'),
    'embedding_provider' => env('AI_EMBEDDINGS_PROVIDER', 'ollama'),
    'embedding_model' => env('OLLAMA_EMBEDDING_MODEL', 'bge-m3'),
    'dimensions' => (int) env('EMBEDDING_DIMENSIONS', 1024),

    // Chunking: about 4 characters per token.
    'chunk_tokens' => (int) env('RAG_CHUNK_TOKENS', 512),
    'overlap_tokens' => (int) env('RAG_OVERLAP_TOKENS', 64),

    // Retrieval.
    'top_k' => (int) env('RAG_TOP_K', 5),
    'min_similarity' => (float) env('RAG_MIN_SIMILARITY', 0.35),

    // Reranking needs a provider that offers it (cohere, jina, voyageai). Empty = off.
    'rerank_provider' => env('RAG_RERANK_PROVIDER') ?: null,

];
