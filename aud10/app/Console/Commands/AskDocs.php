<?php

namespace App\Console\Commands;

use App\Actions\AnswerQuestion;
use App\Models\Chunk;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('docs:ask {question} {--mode=dense : off, dense, keyword or hybrid}')]
#[Description('Ask the documents a question from the terminal')]
class AskDocs extends Command
{
    public function handle(AnswerQuestion $answerQuestion): int
    {
        $answer = $answerQuestion->handle($this->argument('question'), $this->option('mode'));

        if ($answer->sources->isNotEmpty()) {
            $this->table(['#', 'score', 'found by', 'source'], $answer->sources->values()->map(fn (Chunk $chunk, int $i) => [
                $i + 1,
                $chunk->score,
                collect($chunk->ranks ?? [$answer->mode => $i + 1])->map(fn ($rank, $by) => "{$by} #{$rank}")->implode(', '),
                $chunk->label(),
            ]));
        }

        $this->newLine();
        $this->line($answer->text);
        $this->newLine();
        $this->comment(collect($answer->timings)->map(fn ($ms, $step) => "{$step} {$ms} ms")->implode(' · '));

        return self::SUCCESS;
    }
}
