<?php

namespace App\Http\Requests\Connections;

use App\Enums\AiProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAiConnectionRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $provider = AiProvider::tryFrom((string) $this->input('provider'));

        return [
            'provider' => ['required', Rule::enum(AiProvider::class)],
            'model' => ['required', 'string', 'max:200', 'regex:/^[A-Za-z0-9._:\/@-]+$/'],
            'api_key' => [Rule::requiredIf((bool) $provider?->needsKey()), 'nullable', 'string', 'max:4000'],
            'region' => [Rule::requiredIf((bool) $provider?->needsRegion()), 'nullable', 'regex:/^[a-z]{2}-[a-z]+-\d$/'],
        ];
    }
}
