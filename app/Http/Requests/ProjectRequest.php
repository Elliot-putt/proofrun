<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'repository' => [$this->isMethod('post') ? 'required' : 'sometimes', 'string', 'max:200'],
            'deploy_branch' => ['required', 'string', 'max:200'],
            'app_url' => ['required', 'url:http,https', 'max:2000'],
            'instructions' => ['nullable', 'string', 'max:10000'],
            'ai_connection_id' => ['nullable', Rule::exists('ai_connections', 'id')->where('user_id', $this->user()->id)],
            'enabled' => ['sometimes', 'boolean'],
            'comment_on_pull_request' => ['sometimes', 'boolean'],
        ];
    }
}
