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
            'pull_request' => ['nullable', 'integer', 'min:1'],
            'commit' => ['nullable', 'string', 'regex:/^[0-9a-f]{7,40}$/i'],
        ];
    }

    public function project(): Project
    {
        return $this->attributes->get('project');
    }

    public function pullRequestNumber(): ?int
    {
        return $this->filled('pull_request') ? $this->integer('pull_request') : null;
    }

    public function commit(): ?string
    {
        return $this->validated('commit');
    }
}
