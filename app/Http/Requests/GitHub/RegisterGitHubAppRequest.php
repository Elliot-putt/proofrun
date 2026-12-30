<?php

namespace App\Http\Requests\GitHub;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RegisterGitHubAppRequest extends FormRequest
{
    public const STATE = 'github_app_state';

    public function authorize(): bool
    {
        $state = (string) $this->session()->pull(self::STATE);

        return Gate::allows('setup-github-app') && filled($state) && hash_equals($state, (string) $this->query('state'));
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'alpha_dash:ascii'],
        ];
    }
}
