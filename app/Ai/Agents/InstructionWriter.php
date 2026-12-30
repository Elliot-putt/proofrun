<?php

namespace App\Ai\Agents;

use Illuminate\Support\Facades\View;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Promptable;
use Stringable;

class InstructionWriter implements Agent
{
    use Promptable;

    public function instructions(): Stringable|string
    {
        return trim(View::make('prompts.instructions.system')->render());
    }
}
