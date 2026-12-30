<?php

namespace App\Http\Controllers\GitHub;

use App\Actions\GitHub\LinkGitHubAccount;
use App\Actions\GitHub\SignInWithGitHub;
use App\Http\Controllers\Controller;
use App\Integrations\GitHub\GitHubAppCredentials;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

class GitHubAuthController extends Controller
{
    public function __construct(private readonly GitHubAppCredentials $credentials)
    {
    }

    public function create(): SymfonyRedirect
    {
        abort_unless($this->credentials->configureSocialite(), 404);

        return Socialite::driver('github')->with(['prompt' => 'select_account'])->redirect();
    }

    public function store(Request $request, LinkGitHubAccount $link, SignInWithGitHub $signIn): RedirectResponse
    {
        abort_unless($this->credentials->configureSocialite(), 404);

        $github = rescue(fn () => Socialite::driver('github')->user());

        if ($github === null) {
            return to_route($request->user() ? 'connections.index' : 'login')->with('error', 'GitHub sign-in did not complete. Try again.');
        }

        if ($request->user()) {
            abort_unless($request->user()->hasVerifiedEmail(), 403, 'Verify your email address before connecting GitHub.');

            $link->handle($request->user(), $github);

            return to_route('connections.index')->with('status', 'GitHub connected.');
        }

        Auth::login($signIn->handle($github), remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
