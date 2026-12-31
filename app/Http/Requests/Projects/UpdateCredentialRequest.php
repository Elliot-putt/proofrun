<?php

namespace App\Http\Requests\Projects;

use Illuminate\Validation\Rule;

class UpdateCredentialRequest extends StoreCredentialRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'name' => ['required', 'string', 'max:80', Rule::unique('project_credentials')->where('project_id', $this->route('project')->id)->ignore($this->route('credential')->id)],
            'password' => ['nullable', 'string', 'max:200'],
        ];
    }
}
