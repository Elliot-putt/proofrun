<?php

namespace App\Http\Requests\Projects;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCredentialRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('project_credentials')->where('project_id', $this->route('project')->id)],
            'username' => ['required', 'string', 'max:200'],
            'password' => ['required', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
