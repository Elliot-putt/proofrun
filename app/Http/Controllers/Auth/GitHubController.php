<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\GitHubAccount;
use App\Models\User;
use App\Services\GitHub\GitHubAppCredentials;
use App\Services\GitHub\GitHubClient;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

class GitHubController extends Controller
{
    public function __construct(private readonly GitHubAppCredentials $credentials)
    {
    }

    public function redirect(): SymfonyRedirect
    {
        abort_unless($this->credentials->configureSocialite(), 404);

        return Socialite::driver('github')->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless($this->credentials->configureSocialite(), 404);

        try {
            $github = Socialite::driver('github')->user();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route($request->user() ? 'connections.index' : 'login')->with('status', 'GitHub sign-in did not complete. Try again.');
        }

        $owner = GitHubAccount::query()->where('github_id', $github->getId())->first()?->user;

        if ($current = $request->user()) {
            abort_unless($current->hasVerifiedEmail(), 403, 'Verify your email address before connecting GitHub.');

            if ($owner && $owner->isNot($current)) {
                return redirect()->route('connections.index')->with('status', 'That GitHub account is already connected to another user.');
            }

            $this->link($current, $github);

            return redirect()->route('connections.index')->with('status', 'GitHub connected.');
        }

        if ($owner === null) {
            if (! $github->getEmail()) {
                return redirect()->route('register')->with('status', 'GitHub did not share an email address. Register with email first, then connect GitHub.');
            }

            if (User::query()->where('email', $github->getEmail())->exists()) {
                return redirect()->route('login')->with('status', 'You already have an account. Sign in with your password, then connect GitHub under Connections.');
            }

            $owner = User::create(['name' => $github->getName() ?: $github->getNickname(), 'email' => $github->getEmail()]);
            $owner->forceFill(['email_verified_at' => now()])->save();
            event(new Registered($owner));
        }

        $this->link($owner, $github);
        Auth::login($owner, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function disconnect(Request $request, int $account): RedirectResponse
    {
        $user = $request->user();
        $linked = $user->githubAccounts()->findOrFail($account);

        abort_if($user->password === null && $user->githubAccounts()->count() === 1, 409, 'Set a password before disconnecting your only GitHub account.');

        $linked->delete();

        return back()->with('status', "Disconnected {$linked->login}.");
    }

    private function link(User $user, SocialiteUser $github): void
    {
        $account = $user->githubAccounts()->updateOrCreate(['github_id' => $github->getId()], [
            'login' => $github->getNickname(),
            'token' => $github->token,
            'refresh_token' => $github->refreshToken,
            'token_expires_at' => $github->expiresIn ? now()->addSeconds($github->expiresIn) : null,
        ]);

        Cache::forget(GitHubClient::repositoriesCacheKey($account));
    }
}
