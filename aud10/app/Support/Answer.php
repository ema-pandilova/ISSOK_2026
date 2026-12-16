<?php

namespace App\Support;

use App\Models\Chunk;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Everything one question produced: the answer and what led to it.
 */
final readonly class Answer
{
    /**
     * @param  Collection<int, Chunk>  $sources
     * @param  array{embed: int, search: int, generate: int}  $timings  milliseconds
     */
    public function __construct(
        public string $question,
        public string $mode,
        public string $text,
        public Collection $sources,
        public string $instructions,
        public string $prompt,
        public array $timings,
    ) {}

    /**
     * The answer as HTML: Markdown with any HTML escaped, and every [n]
     * that points to a real source turned into a link to it
     * (small models sometimes write [[n]], that becomes [n] too).
     */
    public function html(): HtmlString
    {
        $html = Str::markdown($this->text, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
        $count = $this->sources->count();

        $html = preg_replace_callback('/<code.*?<\/code>|\[\[?(\d+)\]\]?/s', function ($m) use ($count) {
            $n = isset($m[1]) ? (int) $m[1] : 0;

            return $n >= 1 && $n <= $count
                ? "<a class=\"cite\" href=\"#source-{$n}\">[{$n}]</a>"
                : $m[0];
        }, $html);

        return new HtmlString($html);
    }
}
