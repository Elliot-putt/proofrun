<?php

namespace App\Exceptions;

class RunCannotStart extends ProofrunException
{
    public static function runnerMissing(): self
    {
        return new self('Your runner is not set up. Deploy it under Connections.');
    }

    public static function modelMissing(): self
    {
        return new self('Add an AI model under Connections before running tests.');
    }

    public static function cloudflareMissing(): self
    {
        return new self('Workers AI needs a Cloudflare connection.');
    }

    public static function noWriteAccess(string $repository): self
    {
        return new self("None of your GitHub accounts has write access to {$repository}.");
    }

    public function report(): bool
    {
        return false;
    }
}
