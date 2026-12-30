<?php

namespace App\Contracts;

use App\Data\Integrations\CloudflareAccountData;
use Illuminate\Support\Collection;

interface CloudflareApi
{
    /** @return Collection<int, CloudflareAccountData> */
    public function accounts(string $token): Collection;
}
