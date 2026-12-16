@extends('layout')

@section('content')
    <form method="POST" action="{{ route('ask.store') }}" id="ask">
        @csrf
        <textarea name="question" rows="2" placeholder="Ask a question about Laravel 13" required>{{ old('question', $answer?->question) }}</textarea>
        <div class="row">
            <div class="modes">
                @foreach (['off' => 'RAG off', 'dense' => 'Dense', 'keyword' => 'Keyword', 'hybrid' => 'Hybrid'] as $value => $label)
                    <label><input type="radio" name="mode" value="{{ $value }}" @checked(old('mode', $answer?->mode ?? 'dense') === $value)>{{ $label }}</label>
                @endforeach
            </div>
            <button type="submit">Ask</button>
            <span class="muted" id="waiting" hidden>Searching the documents, then the model writes the answer…</span>
        </div>
        <div class="examples">
            Try:
            @foreach ([
                'How do I store embeddings in a Laravel migration and search them?',
                'Како да зачувам вектори во базата и да барам слични записи?',
                'whereVectorSimilarTo minSimilarity',
                'How do I send an email in the background so the user does not wait?',
            ] as $example)
                <a onclick="document.querySelector('textarea').value = this.textContent">{{ $example }}</a>
            @endforeach
        </div>
        @error('question') <div class="error">{{ $message }}</div> @enderror
    </form>

    @if ($error)
        <div class="error">{{ $error }}</div>
    @endif

    @if ($answer)
        <h2>Answer <span class="tag">{{ $answer->mode === 'off' ? 'RAG off: the model alone' : $answer->mode.' search' }}</span></h2>
        <div class="answer">{{ $answer->html() }}</div>

        @if ($answer->mode !== 'off')
            <h2>Sources</h2>
            @if ($answer->sources->isEmpty())
                <p class="muted">No sources found. The model was told so.</p>
            @endif
            <ol class="sources">
                @foreach ($answer->sources as $i => $chunk)
                    <li id="source-{{ $i + 1 }}">
                        <strong>[{{ $i + 1 }}]</strong>
                        <a href="{{ $chunk->link() }}" target="_blank">{{ $chunk->label() }}</a>
                        <div class="meta">
                            score {{ $chunk->score }}
                            @if ($chunk->ranks)
                                · found by {{ collect($chunk->ranks)->map(fn ($rank, $by) => "$by #$rank")->implode(', ') }}
                            @endif
                            · {{ $chunk->tokens }} tokens
                        </div>
                        <details><summary>chunk text</summary><pre>{{ $chunk->content }}</pre></details>
                    </li>
                @endforeach
            </ol>
        @endif

        <h2>What the model saw</h2>
        @php($total = max(array_sum($answer->timings), 1))
        <div class="timing">
            @foreach ($answer->timings as $step => $ms)
                @if ($ms > 0)
                    <div class="{{ $step }}" style="flex: {{ max($ms / $total, 0.09) }}" title="{{ $step }}">{{ $step }} {{ number_format($ms) }} ms</div>
                @endif
            @endforeach
        </div>
        <p class="muted">Total {{ number_format($total) }} ms.</p>
        <details>
            <summary>Show the prompt: instructions + {{ $answer->sources->count() }} sources + the question (about {{ number_format(\App\Actions\ChunkText::tokens($answer->instructions.$answer->prompt)) }} tokens)</summary>
            <pre class="prompt">{{ $answer->instructions }}</pre>
            <pre class="prompt">{{ $answer->prompt }}</pre>
        </details>
    @endif

    <script>
        document.getElementById('ask').addEventListener('submit', () => {
            document.querySelector('#ask button').disabled = true;
            document.getElementById('waiting').hidden = false;
        });
    </script>
@endsection
