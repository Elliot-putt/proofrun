<?php

namespace App\Integrations\Runner;

class RunnerEndpoint
{
    public function __construct(
        public readonly string $url,
        public readonly string $secret,
    ) {
    }
}
