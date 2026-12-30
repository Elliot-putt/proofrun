<?php

namespace App\Contracts;

interface SlackApi
{
    /** The workspace the bot token belongs to. */
    public function workspace(string $token): string;

    /** @return list<string> */
    public function channels(string $token): array;
}
