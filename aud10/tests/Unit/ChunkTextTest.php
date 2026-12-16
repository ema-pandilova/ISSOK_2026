<?php

namespace Tests\Unit;

use App\Actions\ChunkText;
use PHPUnit\Framework\TestCase;

class ChunkTextTest extends TestCase
{
    private function sentence(int $i): string
    {
        return "Sentence number {$i} explains one small idea about Laravel queues and workers.";
    }

    public function test_a_short_text_is_one_chunk_with_its_heading_and_anchor(): void
    {
        $text = "<a name=\"form-requests\"></a>\n## Form Requests\n\nForm requests hold validation rules.";

        $chunks = (new ChunkText)->handle($text, maxTokens: 512, overlapTokens: 64);

        $this->assertCount(1, $chunks);
        $this->assertSame('Form Requests', $chunks[0]['heading']);
        $this->assertSame('form-requests', $chunks[0]['anchor']);
        $this->assertSame('Form requests hold validation rules.', $chunks[0]['content']);
        $this->assertSame(ChunkText::tokens('Form requests hold validation rules.'), $chunks[0]['tokens']);
    }

    public function test_every_heading_starts_a_new_chunk(): void
    {
        $text = "## Routing\n\nRoutes live in routes/web.php.\n\n### Route Parameters\n\nUse {id} in the URI.";

        $chunks = (new ChunkText)->handle($text, maxTokens: 512, overlapTokens: 64);

        $this->assertSame(['Routing', 'Routing › Route Parameters'], array_column($chunks, 'heading'));
    }

    public function test_long_sections_are_split_and_no_chunk_is_too_big(): void
    {
        $paragraphs = [];
        for ($p = 0; $p < 12; $p++) {
            $paragraphs[] = implode(' ', array_map(fn ($i) => $this->sentence($p * 10 + $i), range(1, 6)));
        }
        $text = "## Queues\n\n".implode("\n\n", $paragraphs);

        $chunks = (new ChunkText)->handle($text, maxTokens: 200, overlapTokens: 30);

        $this->assertGreaterThan(3, count($chunks));
        foreach ($chunks as $chunk) {
            $this->assertLessThanOrEqual(200 + 30, $chunk['tokens']);
            $this->assertSame('Queues', $chunk['heading']);
        }
    }

    public function test_consecutive_chunks_overlap(): void
    {
        $paragraphs = [];
        for ($p = 0; $p < 8; $p++) {
            $paragraphs[] = implode(' ', array_map(fn ($i) => $this->sentence($p * 10 + $i), range(1, 6)));
        }
        $chunks = (new ChunkText)->handle("## Queues\n\n".implode("\n\n", $paragraphs), maxTokens: 200, overlapTokens: 30);

        for ($i = 1; $i < count($chunks); $i++) {
            $previous = $chunks[$i - 1]['content'];
            $firstSentence = strtok($chunks[$i]['content'], '.').'.';
            $this->assertStringContainsString($firstSentence, $previous, "chunk {$i} should start with the end of chunk ".($i - 1));
        }
    }

    public function test_a_code_block_is_never_split_on_blank_lines(): void
    {
        $code = "```php\n\$a = 1;\n\n\$b = 2;\n```";
        $chunks = (new ChunkText)->handle("## Example\n\nBefore.\n\n{$code}\n\nAfter.", maxTokens: 512, overlapTokens: 0);

        $this->assertCount(1, $chunks);
        $this->assertStringContainsString($code, $chunks[0]['content']);
    }

    public function test_headings_inside_code_blocks_are_ignored(): void
    {
        $text = "## Config\n\n```bash\n# this is a comment, not a heading\nphp artisan migrate\n```";

        $chunks = (new ChunkText)->handle($text, maxTokens: 512, overlapTokens: 0);

        $this->assertCount(1, $chunks);
        $this->assertSame('Config', $chunks[0]['heading']);
    }
}
