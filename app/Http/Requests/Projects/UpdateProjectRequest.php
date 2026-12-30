<?php

namespace App\Http\Requests\Projects;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateProjectRequest extends FormRequest
{
    private const LOCAL_HOSTS = ['localhost', '127.', 'host.docker.internal'];

    protected function prepareForValidation(): void
    {
        $url = $this->input('app_url');
        $hosts = $this->input('allowed_hosts');

        if (is_string($url) && filled($url) && ! Str::contains($url, '://')) {
            $this->merge(['app_url' => $this->withScheme($url)]);
        }

        if (is_string($this->input('slack_channel'))) {
            $this->merge(['slack_channel' => Str::of($this->input('slack_channel'))->trim()->ltrim('#')->lower()->value() ?: null]);
        }

        if (is_string($hosts)) {
            $this->merge(['allowed_hosts' => preg_replace('#https?://([^/\s,]+)[^\s,]*#i', '$1', $hosts)]);
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'deploy_branch' => ['required', 'string', 'max:200'],
            'app_url' => ['required', 'url:http,https', 'max:2000'],
            'allowed_hosts' => ['nullable', 'string', 'max:1000', 'regex:/^([A-Za-z0-9.-]+(:\d+)?[\s,]*){0,20}$/'],
            'instructions' => ['nullable', 'string', 'max:10000'],
            'ai_connection_id' => ['nullable', Rule::exists('ai_connections', 'id')->where('user_id', $this->user()->id)],
            'slack_channel' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9_-]+$/'],
            'auto_fix' => ['sometimes', 'boolean'],
            'enabled' => ['sometimes', 'boolean'],
            'comment_on_pull_request' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'app_url.url' => 'Enter a web address, such as staging.example.com/login.',
            'allowed_hosts.regex' => 'Enter host names separated by spaces, such as cdn.example.com auth.example.com.',
        ];
    }

    private function withScheme(string $url): string
    {
        $scheme = Str::startsWith(Str::lower($url), self::LOCAL_HOSTS) ? 'http://' : 'https://';

        return $scheme.Str::chopStart($url, '/');
    }
}
