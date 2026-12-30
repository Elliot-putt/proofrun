<?php

namespace App\Exceptions;

use Illuminate\Http\RedirectResponse;
use RuntimeException;

class SignInRefused extends RuntimeException
{
    public function __construct(private readonly string $route, string $message)
    {
        parent::__construct($message);
    }

    public function render(): RedirectResponse
    {
        return to_route($this->route)->with('status', $this->getMessage());
    }

    public function report(): bool
    {
        return false;
    }
}
