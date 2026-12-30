<?php

namespace App\Contracts;

use App\Data\Integrations\AiModelData;
use App\Enums\AiProvider;
use Illuminate\Support\Collection;

interface ModelCatalogue
{
    /** @return Collection<int, AiModelData> */
    public function modelsFor(AiProvider $provider): Collection;
}
