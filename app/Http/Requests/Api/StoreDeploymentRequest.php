<?php

namespace App\Http\Requests\Api;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class StoreDeploymentRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'commit' => ['required', 'string', 'regex:/^[0-9a-f]{7,40}$/i'],
        ];
    }

    public function project(): Project
    {
        return $this->user();
    }

    public function commit(): string
    {
        return $this->validated('commit');
    }
}
