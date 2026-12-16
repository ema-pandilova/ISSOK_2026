<?php

namespace App\Http\Controllers;

use App\Actions\AnswerQuestion;
use App\Http\Requests\AskRequest;
use Illuminate\View\View;
use Throwable;

class AskController extends Controller
{
    public function create(): View
    {
        return view('ask', ['answer' => null, 'error' => null]);
    }

    /**
     * The controller only passes the question on: the work is in the Action.
     */
    public function store(AskRequest $request, AnswerQuestion $answerQuestion): View
    {
        try {
            $answer = $answerQuestion->handle($request->validated('question'), $request->validated('mode'));
        } catch (Throwable $e) {
            report($e);

            return view('ask', ['answer' => null, 'error' => 'The model did not answer. Is Ollama running? ('.$e->getMessage().')']);
        }

        return view('ask', ['answer' => $answer, 'error' => null]);
    }
}
