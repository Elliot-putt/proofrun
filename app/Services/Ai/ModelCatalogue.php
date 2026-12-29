<?php

namespace App\Services\Ai;

use App\Enums\AiProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class ModelCatalogue
{
    private const SOURCE = 'https://models.dev/api.json';

    /** @return list<array{id: string, name: string}> */
    public function modelsFor(AiProvider $provider): array
    {
        $models = collect($this->catalogue()[$provider->value]['models'] ?? [])
            ->filter(fn (array $model) => ($model['tool_call'] ?? false) === true && ($model['status'] ?? null) !== 'deprecated');

        return $models
            ->sortByDesc(fn (array $model) => $model['release_date'] ?? '')
            ->map(fn (array $model, string $id) => ['id' => $id, 'name' => $model['name'] ?? $id])
            ->values()
            ->all();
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
