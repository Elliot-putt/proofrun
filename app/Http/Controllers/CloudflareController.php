<?php

namespace App\Http\Controllers;

use App\Jobs\DeployRunner;
use App\Models\User;
use App\Services\Cloudflare\CloudflareApi;
use ElliotPutt\SocialiteCloudflare\Scope;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

class CloudflareController extends Controller
{
    public function __construct(private readonly CloudflareApi $api)
    {
    }

    public function redirect(): SymfonyRedirect
    {
        abort_unless(config('services.cloudflare.client_id'), 404);

        return Socialite::driver('cloudflare')
            ->scopes([...Scope::workerContainers(), ...Scope::workersAi()])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            $reason = Str::limit((string) ($request->query('error_description') ?: $request->query('error')), 300);
            Log::warning('Cloudflare sign-in was refused.', ['error' => $request->query('error'), 'reason' => $reason]);

            return redirect()->route('connections.index')->with('status', "Cloudflare refused the sign-in: {$reason}");
        }

        try {
            $cloudflare = Socialite::driver('cloudflare')->user();
            $accounts = $this->api->accounts($cloudflare->token);
        } catch (Throwable $exception) {
            report($exception);

            if ($exception instanceof RequestException) {
                Log::warning('Cloudflare sign-in was refused.', ['body' => (string) $exception->getResponse()?->getBody()]);
            }

            return redirect()->route('connections.index')->with('status', 'Cloudflare sign-in did not complete. Try again.');
        }

        if ($accounts === []) {
            return redirect()->route('connections.index')->with('status', 'That Cloudflare sign-in has no accounts it can use.');
        }

        $this->connect($request->user(), [
            'auth_type' => 'oauth',
            'access_token' => $cloudflare->token,
            'refresh_token' => $cloudflare->refreshToken,
            'expires_at' => $cloudflare->expiresIn ? now()->addSeconds($cloudflare->expiresIn) : null,
        ], $accounts[0]);

        return redirect()->route('connections.index')->with('status', 'Cloudflare connected. Deploy your runner next.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'api_token' => ['required', 'string', 'max:500'],
            'account_id' => ['nullable', 'string', 'regex:/^[0-9a-f]{32}$/'],
        ]);

        $accounts = $this->api->accounts($data['api_token']);
        $account = isset($data['account_id'])
            ? (collect($accounts)->firstWhere('id', $data['account_id']) ?? ['id' => $data['account_id'], 'name' => $data['account_id']])
            : ($accounts[0] ?? null);

        if ($account === null) {
            throw ValidationException::withMessages(['api_token' => 'Cloudflare did not list any accounts for that token. Check it, or add the account ID.']);
        }

        $this->connect($request->user(), ['auth_type' => 'token', 'access_token' => $data['api_token'], 'refresh_token' => null, 'expires_at' => null], $account);

        return back()->with('status', 'Cloudflare connected. Deploy your runner next.');
    }

    public function account(Request $request): RedirectResponse
    {
        $connection = $request->user()->cloudConnection ?? abort(404);
        $data = $request->validate(['account_id' => ['required', 'string']]);
        $account = collect($this->api->accounts($connection->access_token))->firstWhere('id', $data['account_id']) ?? abort(422);

        $connection->update(['account_id' => $account['id'], 'account_name' => $account['name'], 'runner_url' => null, 'runner_status' => 'not_deployed']);

        return back()->with('status', 'Account changed. Deploy your runner again.');
    }

    public function deploy(Request $request): RedirectResponse
    {
        $connection = $request->user()->cloudConnection ?? abort(404);

        if ($connection->runner_status !== 'deploying') {
            $connection->update(['runner_status' => 'deploying', 'runner_error' => null]);
            DeployRunner::dispatch($connection);
        }

        return back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        $connection = $request->user()->cloudConnection;

        if ($connection?->auth_type === 'oauth') {
            try {
                Socialite::driver('cloudflare')->revokeToken($connection->refresh_token ?? $connection->access_token);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        $connection?->delete();

        return back()->with('status', 'Cloudflare disconnected. The runner stays in your account until you delete it there.');
    }

    /**
     * @param  array<string, mixed>  $credentials
     * @param  array{id: string, name: string}  $account
     */
    private function connect(User $user, array $credentials, array $account): void
    {
        $user->cloudConnection()->updateOrCreate([], [
            ...$credentials,
            'account_id' => $account['id'],
            'account_name' => $account['name'],
            'runner_url' => null,
            'runner_status' => 'not_deployed',
            'runner_error' => null,
        ]);
    }
}
