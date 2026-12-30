<?php

namespace App\Http\Requests\Projects;

class StoreProjectRequest extends UpdateProjectRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'repository' => ['required', 'string', 'max:200'],
        ];
    }
}
