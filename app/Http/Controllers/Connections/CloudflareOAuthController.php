<?php

namespace App\Http\Controllers\Connections;

use App\Actions\Connections\ConnectCloudflareWithOAuth;
use App\Http\Controllers\Controller;
use ElliotPutt\SocialiteCloudflare\Scope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

class CloudflareOAuthController extends Controller
{
    public function create(): SymfonyRedirect
    {
        abort_if(blank(config('services.cloudflare.client_id')), 404);

        return Socialite::driver('cloudflare')
            ->scopes([...Scope::workerContainers(), ...Scope::workersAi()])
            ->redirect();
    }

    public function store(Request $request, ConnectCloudflareWithOAuth $connect): RedirectResponse
    {
        $error = $request->query('error_description') ?: $request->query('error');

        $connect->handle($request->user(), is_string($error) ? $error : null);

        return to_route('connections.index')->with('status', 'Cloudflare connected. Deploy your runner next.');
    }
}
