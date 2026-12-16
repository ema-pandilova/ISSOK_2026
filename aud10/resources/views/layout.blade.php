<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Ask the Laravel docs' }}</title>
    <style>
        :root { --green: #188038; --grey: #6b6b6b; --line: #e3e3e3; --soft: #f6f6f6; }
        * { box-sizing: border-box; }
        body { margin: 0; font: 18px/1.55 "Helvetica Neue", Helvetica, Arial, sans-serif; color: #111; background: #fff; }
        header { border-bottom: 1px solid var(--line); }
        header .bar, main { max-width: 1100px; margin: 0 auto; padding: 0 28px; }
        header .bar { display: flex; align-items: baseline; gap: 28px; height: 64px; }
        header .name { font-weight: 700; font-size: 20px; }
        header nav a { color: #111; text-decoration: none; margin-right: 18px; }
        header nav a.on { color: var(--green); font-weight: 600; }
        header .stack { margin-left: auto; color: var(--grey); font-size: 14px; }
        main { padding-top: 28px; padding-bottom: 80px; }
        h2 { font-size: 15px; text-transform: uppercase; letter-spacing: .08em; color: var(--grey); margin: 36px 0 12px; font-weight: 600; }
        a { color: var(--green); }
        textarea, input[type=file] { width: 100%; font: inherit; padding: 12px 14px; border: 1px solid #bdbdbd; border-radius: 6px; }
        textarea:focus { outline: 2px solid var(--green); border-color: transparent; }
        button { font: inherit; font-weight: 600; background: #111; color: #fff; border: 0; border-radius: 6px; padding: 10px 22px; cursor: pointer; }
        button:disabled { background: var(--grey); cursor: wait; }
        .row { display: flex; align-items: center; gap: 18px; margin-top: 14px; flex-wrap: wrap; }
        .modes { display: inline-flex; border: 1px solid #bdbdbd; border-radius: 6px; overflow: hidden; }
        .modes label { padding: 8px 16px; cursor: pointer; border-right: 1px solid #bdbdbd; font-size: 16px; }
        .modes label:last-child { border-right: 0; }
        .modes input { display: none; }
        .modes label:has(input:checked) { background: #111; color: #fff; }
        .examples { font-size: 15px; color: var(--grey); margin-top: 12px; }
        .examples a { margin-right: 14px; cursor: pointer; }
        .error { border-left: 4px solid #b3261e; padding: 8px 14px; background: #fbeeee; margin-top: 18px; }
        .status { border-left: 4px solid var(--green); padding: 8px 14px; background: #eef6f0; margin-bottom: 18px; }
        .answer { font-size: 20px; }
        .answer pre, pre.prompt, pre.chunk { background: #1e1f22; color: #e8e8e8; padding: 14px 16px; border-radius: 6px; overflow-x: auto; font: 15px/1.5 Menlo, "Courier New", monospace; }
        .answer code { font-family: Menlo, "Courier New", monospace; font-size: .85em; background: var(--soft); padding: 1px 5px; border-radius: 4px; }
        .answer pre code { background: none; padding: 0; font-size: 1em; }
        a.cite { font-weight: 700; text-decoration: none; }
        .tag { font-size: 13px; color: var(--grey); border: 1px solid var(--line); border-radius: 4px; padding: 1px 7px; margin-left: 8px; vertical-align: middle; }
        ol.sources { padding-left: 0; list-style: none; }
        ol.sources li { padding: 10px 0; border-bottom: 1px solid var(--line); }
        ol.sources .meta { color: var(--grey); font-size: 15px; }
        ol.sources details { margin-top: 6px; font-size: 15px; }
        ol.sources pre { white-space: pre-wrap; background: var(--soft); padding: 10px 12px; border-radius: 6px; font: 14px/1.5 Menlo, monospace; }
        .timing { display: flex; height: 34px; border-radius: 6px; overflow: hidden; margin: 8px 0 4px; font-size: 14px; }
        .timing div { display: flex; align-items: center; padding: 0 10px; white-space: nowrap; color: #fff; min-width: 0; }
        .timing .embed { background: #7a7a7a; } .timing .search { background: #444; } .timing .generate { background: var(--green); }
        .muted { color: var(--grey); font-size: 15px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid var(--line); }
        th { font-size: 14px; color: var(--grey); font-weight: 600; }
        .chunk-head { font-size: 15px; color: var(--grey); margin: 22px 0 6px; }
        pre.chunk, pre.prompt { white-space: pre-wrap; }
        details summary { cursor: pointer; color: var(--green); }
        pre.chunk mark { background: var(--green); color: #fff; padding: 0 2px; }
    </style>
</head>
<body>
<header>
    <div class="bar">
        <span class="name">Ask the Laravel docs</span>
        <nav>
            <a href="{{ route('ask') }}" @class(['on' => request()->routeIs('ask*')])>Ask</a>
            <a href="{{ route('documents.index') }}" @class(['on' => request()->routeIs('documents.*')])>Documents</a>
        </nav>
        <span class="stack">{{ config('rag.chat_model') }} · {{ config('rag.embedding_model') }} · pgvector</span>
    </div>
</header>
<main>
    @yield('content')
</main>
</body>
</html>
