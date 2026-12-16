@extends('layout', ['title' => 'Documents'])

@section('content')
    <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data">
        @csrf
        <h2 style="margin-top: 0">Add a document (.md, .txt or .pdf)</h2>
        <div class="row" style="margin-top: 0">
            <input type="file" name="file" required style="flex: 1">
            <button type="submit">Load, chunk, embed, store</button>
        </div>
        @error('file') <div class="error">{{ $message }}</div> @enderror
    </form>

    <h2>{{ $documents->count() }} documents, {{ $documents->sum('chunks_count') }} chunks</h2>
    <table>
        <tr><th>Title</th><th>File</th><th>Chunks</th></tr>
        @foreach ($documents as $document)
            <tr>
                <td><a href="{{ route('documents.show', $document) }}">{{ $document->title }}</a></td>
                <td class="muted">{{ $document->source }}</td>
                <td>{{ $document->chunks_count }}</td>
            </tr>
        @endforeach
    </table>
@endsection
