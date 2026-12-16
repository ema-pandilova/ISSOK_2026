<?php

namespace App\Actions;

use Illuminate\Support\Str;
use InvalidArgumentException;
use Smalot\PdfParser\Parser;

/**
 * Ingestion, step 1: turn a file into plain text and a title.
 */
final class LoadDocument
{
    /**
     * @return array{title: string, text: string}
     */
    public function handle(string $path, ?string $name = null): array
    {
        $name ??= basename($path);
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        $text = match ($extension) {
            'md', 'markdown', 'txt' => file_get_contents($path),
            'pdf' => (new Parser)->parseFile($path)->getText(),
            default => throw new InvalidArgumentException("Unsupported file type: .{$extension}"),
        };

        $text = str_replace("\r\n", "\n", $text);

        $title = preg_match('/^# (.+)$/m', $text, $m)
            ? trim($m[1])
            : Str::headline(pathinfo($name, PATHINFO_FILENAME));

        return ['title' => $title, 'text' => $this->clean($text)];
    }

    private function clean(string $text): string
    {
        $text = preg_replace('/^# .+\n/m', '', $text, 1);                        // the title, kept separately
        $text = preg_replace('/^(\s*- \[[^\]]*\]\(#[^)]*\)\n)+/m', '', $text, 1); // the table of contents
        $text = preg_replace('/^> \[!(NOTE|WARNING|TIP|IMPORTANT)\]\n/m', '', $text);

        return trim(preg_replace("/\n{3,}/", "\n\n", $text));
    }
}
