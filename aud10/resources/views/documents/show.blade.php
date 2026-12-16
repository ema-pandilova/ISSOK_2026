@extends('layout', ['title' => $document->title])

@section('content')
    @if (session('status'))
        <div class="status">{{ session('status') }}</div>
    @endif

    <p><a href="{{ route('documents.index') }}">Documents</a> › {{ $document->source }}
        @if ($document->url) · <a href="{{ $document->url }}" target="_blank">original</a> @endif
    </p>
    <h1 style="margin: 0">{{ $document->title }}</h1>
    <p class="muted">{{ $chunks->count() }} chunks · up to {{ config('rag.chunk_tokens') }} tokens each, {{ config('rag.overlap_tokens') }} tokens of overlap (in green: repeated from the chunk before)</p>

    @foreach ($chunks as $i => $chunk)
        <div class="chunk-head" id="chunk-{{ $chunk->position }}">
            #{{ $chunk->position }} · {{ $chunk->tokens }} tokens · {{ $chunk->heading ?? 'no heading' }}
        </div>
        @php($overlap = $overlaps[$i])
        <pre class="chunk">@if ($overlap !== '')<mark>{{ $overlap }}</mark>{{ substr($chunk->content, strlen($overlap)) }}@else{{ $chunk->content }}@endif</pre>
    @endforeach
@endsection
