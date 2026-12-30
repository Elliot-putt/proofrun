<?php

namespace App\Integrations\Ai;

use App\Contracts\ModelCatalogue;
use App\Data\Integrations\AiModelData;
use App\Enums\AiProvider;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class ModelsDevCatalogue implements ModelCatalogue
{
    private const SOURCE = 'https://models.dev/api.json';

    public function modelsFor(AiProvider $provider): Collection
    {
        return collect(data_get($this->catalogue(), "{$provider->value}.models"))
            ->filter(fn (array $model) => data_get($model, 'tool_call') === true && data_get($model, 'status') !== 'deprecated')
            ->sortByDesc(fn (array $model) => data_get($model, 'release_date', ''))
            ->map(fn (array $model, string $id) => new AiModelData($id, data_get($model, 'name', $id)))
            ->values();
    }

    /** @return array<string, mixed> */
    private function catalogue(): array
    {
        try {
            return Cache::remember('models.dev', now()->addHours(12), fn () => Http::timeout(15)->get(self::SOURCE)->throw()->json());
        } catch (Throwable $exception) {
            report($exception);

            return [];
        }
    }
}
