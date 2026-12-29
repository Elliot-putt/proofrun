<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($url = $this->input('app_url')) && $url !== '' && ! str_contains($url, '://')) {
            $local = preg_match('#^(localhost|127\.|host\.docker\.internal)#i', $url) === 1;
            $this->merge(['app_url' => ($local ? 'http://' : 'https://').ltrim($url, '/')]);
        }

        if (is_string($hosts = $this->input('allowed_hosts'))) {
            $this->merge(['allowed_hosts' => preg_replace('#https?://([^/\s,]+)[^\s,]*#i', '$1', $hosts)]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'app_url.url' => 'Enter a web address, such as staging.example.com/login.',
            'allowed_hosts.regex' => 'Enter host names separated by spaces, such as cdn.example.com auth.example.com.',
        ];
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'repository' => [$this->isMethod('post') ? 'required' : 'sometimes', 'string', 'max:200'],
            'deploy_branch' => ['required', 'string', 'max:200'],
            'app_url' => ['required', 'url:http,https', 'max:2000'],
            'allowed_hosts' => ['nullable', 'string', 'max:1000', 'regex:/^([A-Za-z0-9.-]+(:\d+)?[\s,]*){0,20}$/'],
            'instructions' => ['nullable', 'string', 'max:10000'],
            'ai_connection_id' => ['nullable', Rule::exists('ai_connections', 'id')->where('user_id', $this->user()->id)],
            'enabled' => ['sometimes', 'boolean'],
            'comment_on_pull_request' => ['sometimes', 'boolean'],
        ];
    }
}
