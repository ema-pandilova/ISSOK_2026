<?php

namespace App\Console\Commands;

use App\Ai\Agents\DocsAgent;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\ToolCall;
use Laravel\Ai\Streaming\Events\ToolResult;

#[Signature('docs:agent {question}')]
#[Description('Ask the agent: it decides when to search the documents')]
class AskAgent extends Command
{
    /**
     * stream() gives us every event while it happens: the tool call the model asks for,
     * the result of our PHP class, and then the answer, piece by piece.
     */
    public function handle(): int
    {
        $this->newLine();

        foreach ((new DocsAgent)->stream($this->argument('question')) as $event) {
            match (true) {
                $event instanceof ToolCall => $this->toolCall($event),
                $event instanceof ToolResult => $this->toolResult($event),
                $event instanceof TextDelta => $this->output->write($event->delta),
                default => null,
            };
        }

        $this->newLine(2);

        return self::SUCCESS;
    }

    private function toolCall(ToolCall $event): void
    {
        $arguments = json_encode($event->toolCall->arguments, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->line("<fg=yellow>The model asks for a tool:</> {$event->toolCall->name}({$arguments})");
    }

    private function toolResult(ToolResult $event): void
    {
        preg_match_all('/^## (.+)\nhttp/m', (string) $event->toolResult->result, $sections);

        $this->line('<fg=green>Laravel runs handle() and sends back:</>');
        $this->line(collect($sections[1])->map(fn ($section) => "  - {$section}")->implode("\n"));
        $this->newLine();
    }
}
