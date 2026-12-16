<?php

namespace App\Actions;

/**
 * Ingestion, step 2: cut a document into chunks of about $maxTokens tokens.
 *
 * Every Markdown heading starts a new chunk. A long section is packed
 * paragraph by paragraph, and every next chunk starts with the end of the
 * previous one ($overlapTokens), so a sentence on the border is never lost.
 */
final class ChunkText
{
    /**
     * @return list<array{heading: ?string, anchor: ?string, content: string, tokens: int}>
     */
    public function handle(string $text, ?int $maxTokens = null, ?int $overlapTokens = null): array
    {
        $maxTokens ??= config('rag.chunk_tokens');
        $overlapTokens ??= config('rag.overlap_tokens');

        $chunks = [];

        foreach ($this->sections($text) as $section) {
            foreach ($this->pack($section['paragraphs'], $maxTokens, $overlapTokens) as $content) {
                $chunks[] = [
                    'heading' => $section['heading'],
                    'anchor' => $section['anchor'],
                    'content' => $content,
                    'tokens' => self::tokens($content),
                ];
            }
        }

        return $chunks;
    }

    /**
     * The estimate used everywhere in the demo: about 4 characters per token.
     */
    public static function tokens(string $text): int
    {
        return (int) ceil(mb_strlen($text) / 4);
    }

    /**
     * Split on Markdown headings (not inside code blocks).
     *
     * @return list<array{heading: ?string, anchor: ?string, paragraphs: list<string>}>
     */
    private function sections(string $text): array
    {
        $sections = [];
        $current = ['heading' => null, 'anchor' => null, 'lines' => []];
        $path = [];            // level => heading, for "Agents › Prompting"
        $anchor = null;        // <a name="..."> right before a heading
        $inCode = false;

        foreach (explode("\n", str_replace("\r\n", "\n", $text)) as $line) {
            if (str_starts_with(ltrim($line), '```')) {
                $inCode = ! $inCode;
            }

            if (! $inCode && preg_match('/^<a name="([^"]+)"><\/a>$/', trim($line), $m)) {
                $anchor = $m[1];

                continue;
            }

            if (! $inCode && preg_match('/^(#{2,6})\s+(.+)$/', $line, $m)) {
                $level = strlen($m[1]);
                $path = array_filter($path, fn ($l) => $l < $level, ARRAY_FILTER_USE_KEY);
                $path[$level] = trim($m[2]);

                $sections[] = $current;
                $current = ['heading' => implode(' › ', $path), 'anchor' => $anchor, 'lines' => []];
                $anchor = null;

                continue;
            }

            $current['lines'][] = $line;
        }

        $sections[] = $current;

        $sections = array_map(fn ($section) => [
            'heading' => $section['heading'],
            'anchor' => $section['anchor'],
            'paragraphs' => $this->paragraphs(implode("\n", $section['lines'])),
        ], $sections);

        return array_values(array_filter($sections, fn ($section) => $section['paragraphs'] !== []));
    }

    /**
     * Split on blank lines, but keep a fenced code block in one piece.
     *
     * @return list<string>
     */
    private function paragraphs(string $text): array
    {
        $paragraphs = [];
        $buffer = [];
        $inCode = false;

        foreach (explode("\n", $text) as $line) {
            if (str_starts_with(ltrim($line), '```')) {
                $inCode = ! $inCode;
            }

            if (! $inCode && trim($line) === '') {
                $paragraphs[] = implode("\n", $buffer);
                $buffer = [];

                continue;
            }

            $buffer[] = $line;
        }

        $paragraphs[] = implode("\n", $buffer);

        return array_values(array_filter(array_map('trim', $paragraphs), fn ($p) => $p !== ''));
    }

    /**
     * Greedy packing: keep adding paragraphs until the next one does not fit.
     *
     * @param  list<string>  $paragraphs
     * @return list<string>
     */
    private function pack(array $paragraphs, int $maxTokens, int $overlapTokens): array
    {
        $chunks = [];
        $current = '';

        foreach ($this->pieces($paragraphs, $maxTokens) as $piece) {
            $candidate = $current === '' ? $piece : $current."\n\n".$piece;

            if ($current !== '' && self::tokens($candidate) > $maxTokens) {
                $chunks[] = $current;
                $overlap = $this->tail($current, $overlapTokens);
                $current = $overlap === '' ? $piece : $overlap."\n\n".$piece;

                continue;
            }

            $current = $candidate;
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    /**
     * A paragraph bigger than a whole chunk is cut into sentences (or lines, for code).
     *
     * @param  list<string>  $paragraphs
     * @return list<string>
     */
    private function pieces(array $paragraphs, int $maxTokens): array
    {
        $pieces = [];

        foreach ($paragraphs as $paragraph) {
            if (self::tokens($paragraph) <= $maxTokens) {
                $pieces[] = $paragraph;

                continue;
            }

            $isCode = str_starts_with($paragraph, '```');
            $units = $isCode ? explode("\n", $paragraph) : preg_split('/(?<=[.!?])\s+/u', $paragraph);
            $glue = $isCode ? "\n" : ' ';
            $buffer = '';

            foreach ($units as $unit) {
                foreach (mb_str_split($unit, $maxTokens * 4) as $part) {
                    $candidate = $buffer === '' ? $part : $buffer.$glue.$part;

                    if ($buffer !== '' && self::tokens($candidate) > $maxTokens) {
                        $pieces[] = $buffer;
                        $buffer = $part;
                    } else {
                        $buffer = $candidate;
                    }
                }
            }

            if ($buffer !== '') {
                $pieces[] = $buffer;
            }
        }

        return $pieces;
    }

    /**
     * The last ~$tokens of a chunk, starting at a sentence or line boundary.
     */
    private function tail(string $text, int $tokens): string
    {
        if ($tokens <= 0) {
            return '';
        }

        $tail = mb_substr($text, -($tokens * 4 - 2));

        if (mb_strlen($tail) < mb_strlen($text)) {
            $tail = preg_match('/(?<=[.!?])\s+|\n/u', $tail, $m, PREG_OFFSET_CAPTURE)
                ? substr($tail, $m[0][1] + strlen($m[0][0]))
                : preg_replace('/^\S*\s+/u', '', $tail);
        }

        return trim($tail);
    }
}
