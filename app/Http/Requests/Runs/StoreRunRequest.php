<?php

namespace App\Http\Requests\Runs;

use Illuminate\Foundation\Http\FormRequest;

class StoreRunRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'pull_request_number' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function pullRequestNumber(): ?int
    {
        return $this->filled('pull_request_number') ? $this->integer('pull_request_number') : null;
    }
}
