<?php

namespace App\Http\Controllers;

use App\Models\GitHubApp;
use App\Models\User;
use App\Services\GitHub\GitHubAppCredentials;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class GitHubAppController extends Controller
{
    public function __construct(private readonly GitHubAppCredentials $credentials)
    {
    }

    public function create(Request $request): Response
    {
        $this->authorizeSetup($request);

        $state = Str::random(40);
        $request->session()->put('github_app_state', $state);
        $url = rtrim(config('app.url'), '/');
        $public = ! preg_match('#^https?://(localhost|127\.|[^/]+\.test(:|/|$))#', $url.'/');

        $manifest = [
            'name' => 'Proofrun '.Str::lower(Str::random(5)),
            'url' => $url,
            'redirect_url' => route('github-app.callback'),
            'callback_urls' => [route('github.callback')],
            'setup_url' => route('projects.create'),
            'public' => true,
            'default_permissions' => [
                'metadata' => 'read',
                'contents' => 'read',
                'pull_requests' => 'write',
                'issues' => 'write',
                'deployments' => 'read',
                'email_addresses' => 'read',
            ],
        ];

        if ($public) {
            $manifest['hook_attributes'] = ['url' => route('webhooks.github'), 'active' => true];
            $manifest['default_events'] = ['pull_request', 'deployment_status'];
        }

        return Inertia::render('GitHubApp/Create', [
            'manifest' => json_encode($manifest),
            'action' => 'https://github.com/settings/apps/new?state='.$state,
            'webhooks' => $public,
        ]);
    }

    public function callback(Request $request): RedirectResponse
    {
        $this->authorizeSetup($request);
        $state = (string) $request->session()->pull('github_app_state');
        abort_unless($state !== '' && hash_equals($state, (string) $request->query('state')), 403);

        $code = (string) $request->query('code');
        abort_unless(preg_match('/^[A-Za-z0-9_-]+$/', $code) === 1, 422);

        $app = Http::accept('application/vnd.github+json')
            ->withHeaders(['User-Agent' => 'Proofrun'])
            ->post(config('proofrun.github.api_url')."/app-manifests/{$code}/conversions")
            ->throw()
            ->json();

        GitHubApp::create([
            'app_id' => $app['id'],
            'slug' => $app['slug'],
            'client_id' => $app['client_id'],
            'client_secret' => $app['client_secret'],
            'private_key' => $app['pem'],
            'webhook_secret' => $app['webhook_secret'] ?? null,
        ]);

        return redirect()->route('connections.index')->with('status', 'GitHub App created. Connect your GitHub account next.');
    }

    private function authorizeSetup(Request $request): void
    {
        abort_if($this->credentials->configured(), 403, 'The GitHub App is already set up.');

        $user = $request->user();
        $admin = config('proofrun.admin_email');

        $allowed = $admin
            ? strcasecmp($user->email, $admin) === 0 && $user->hasVerifiedEmail()
            : app()->isLocal() && $user->id === User::query()->min('id');

        abort_unless($allowed, 403, 'Only the administrator can set up the GitHub App.');
    }
}
