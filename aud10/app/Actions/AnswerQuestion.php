<?php

namespace App\Actions;

use App\Ai\Agents\DocsAssistant;
use App\Ai\Agents\GeneralAssistant;
use App\Support\Answer;

/**
 * The whole query side of RAG: retrieve → augment → generate.
 * Mode "off" asks the same model without any sources, to compare.
 */
final class AnswerQuestion
{
    public function __construct(
        private RetrieveChunks $retrieve,
        private BuildPrompt $buildPrompt,
    ) {}

    public function handle(string $question, string $mode = 'dense'): Answer
    {
        if ($mode === 'off') {
            $agent = new GeneralAssistant;

            $start = hrtime(true);
            $text = $agent->prompt($question)->text;

            return new Answer($question, $mode, $text, collect(), (string) $agent->instructions(), $question,
                ['embed' => 0, 'search' => 0, 'generate' => $this->ms($start)]);
        }

        $start = hrtime(true);
        $vector = $mode === 'keyword' ? [] : $this->retrieve->embed($question);
        $timings['embed'] = $this->ms($start);

        $start = hrtime(true);
        $sources = $this->retrieve->search($question, $vector, $mode);
        $timings['search'] = $this->ms($start);

        $prompt = $this->buildPrompt->handle($question, $sources);

        $agent = new DocsAssistant;

        $start = hrtime(true);
        $text = $agent->prompt($prompt)->text;
        $timings['generate'] = $this->ms($start);

        return new Answer($question, $mode, $text, $sources, (string) $agent->instructions(), $prompt, $timings);
    }

    private function ms(int $start): int
    {
        return (int) round((hrtime(true) - $start) / 1e6);
    }
}
